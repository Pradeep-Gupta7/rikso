<?php
/**
 * Rikso REST API — GET List Users
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/UserRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

try {
    $role = isset($_GET['role']) ? trim($_GET['role']) : null;
    
    // Normalize role string if passed
    if ($role === 'All' || empty($role)) {
        $role = null;
    }

    $userRepo = new UserRepository($conn);
    $users = $userRepo->getAll($role);

    $data = [];
    foreach ($users as $user) {
        $data[] = $user->toArray();
    }

    echo json_encode([
        'success' => true,
        'data' => $data
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error listing users: ' . $e->getMessage()]);
}
