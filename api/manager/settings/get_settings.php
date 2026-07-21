<?php
/**
 * Rikso Get User Settings API
 * GET /api/manager/settings/get_settings.php
 */

require_once __DIR__ . '/../../../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

// Ensure user is logged in
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT setting_key, setting_value FROM user_settings WHERE user_id = :uid");
    $stmt->execute(['uid' => $userId]);
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    echo json_encode([
        'success'  => true,
        'settings' => $settings
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error while retrieving settings: ' . $e->getMessage()]);
}
?>
