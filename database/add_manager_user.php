<?php
/**
 * Safe Seeding of Demo Manager User
 */
require_once __DIR__ . '/../includes/db.php';

if (!$conn) {
    echo "Connection failed: " . $db_connection_error . "\n";
    exit(1);
}

try {
    // Check if manager@rikso.com already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = 'manager@rikso.com' LIMIT 1");
    $stmt->execute();
    $userId = $stmt->fetchColumn();

    if (!$userId) {
        $hash = password_hash('123456', PASSWORD_BCRYPT);
        $conn->exec("INSERT INTO users (id, full_name, email, password_hash, role) VALUES 
            (14, 'Demo Manager', 'manager@rikso.com', '$hash', 'employer')");
        echo "Demo manager user inserted successfully with ID 14.\n";
    } else {
        echo "Demo manager user already exists in database.\n";
    }
} catch (\Exception $e) {
    echo "Error inserting user: " . $e->getMessage() . "\n";
}
