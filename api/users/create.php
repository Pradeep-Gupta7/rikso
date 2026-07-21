<?php
/**
 * Rikso REST API — POST Create User
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/UserRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

$fullName = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$role     = trim($_POST['role'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($fullName) || empty($email) || empty($role) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields (name, email, role, password) are required.']);
    exit();
}

try {
    $userRepo = new UserRepository($conn);

    // Check if email already exists
    $existing = $userRepo->findByEmail($email);
    if ($existing) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email address is already registered.']);
        exit();
    }

    $hashed = password_hash($password, PASSWORD_BCRYPT);

    $newUser = new User([
        'full_name' => $fullName,
        'email' => $email,
        'password_hash' => $hashed,
        'role' => $role
    ]);

    $userRepo->create($newUser);

    echo json_encode([
        'success' => true,
        'message' => 'User created successfully!',
        'user' => $newUser->toArray()
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error creating user: ' . $e->getMessage()]);
}
