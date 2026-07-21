<?php
/**
 * Rikso REST API — POST/DELETE Delete User
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/UserRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : null;

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID is required.']);
    exit();
}

try {
    $userRepo = new UserRepository($conn);

    // Make sure we are not deleting the currently logged in super admin!
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $currentUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    if ($currentUserId === $id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'You cannot delete your own account while logged in.']);
        exit();
    }

    $userRepo->delete($id);

    echo json_encode([
        'success' => true,
        'message' => 'User deleted successfully!'
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error deleting user: ' . $e->getMessage()]);
}
