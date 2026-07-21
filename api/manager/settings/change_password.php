<?php
/**
 * Rikso Change Password API
 * POST /api/manager/settings/change_password.php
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
    exit();
}

$currentPassword = trim($_POST['current_password'] ?? '');
$newPassword     = trim($_POST['new_password'] ?? '');
$confirmPassword = trim($_POST['confirm_password'] ?? '');

if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
    echo json_encode(['success' => false, 'message' => 'All password fields are required.']);
    exit();
}

if ($newPassword !== $confirmPassword) {
    echo json_encode(['success' => false, 'message' => 'New password and confirmation password do not match.']);
    exit();
}

if (strlen($newPassword) < 6) {
    echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters long.']);
    exit();
}

try {
    // Retrieve existing hash
    $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $userId]);
    $currentHash = $stmt->fetchColumn();

    if (!$currentHash) {
        echo json_encode(['success' => false, 'message' => 'User account not found.']);
        exit();
    }

    // Check if the current password is valid
    if (!password_verify($currentPassword, $currentHash)) {
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
        exit();
    }

    // Hash and update
    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
    $stmtUpdate = $conn->prepare("UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id = :id");
    $stmtUpdate->execute(['hash' => $newHash, 'id' => $userId]);

    echo json_encode(['success' => true, 'message' => 'Password updated successfully.']);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error while updating password: ' . $e->getMessage()]);
}
?>
