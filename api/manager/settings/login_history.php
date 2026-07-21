<?php
/**
 * Rikso Login History API
 * GET /api/manager/settings/login_history.php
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
    $stmt = $conn->prepare("SELECT ip_address, user_agent, login_time, status FROM login_history WHERE user_id = :uid ORDER BY login_time DESC LIMIT 10");
    $stmt->execute(['uid' => $userId]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'history' => $history
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error while retrieving login history: ' . $e->getMessage()]);
}
?>
