<?php
/**
 * Rikso REST API — POST Update User
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/UserRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

$id       = isset($_POST['id']) ? (int)$_POST['id'] : null;
$fullName = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$role     = trim($_POST['role'] ?? '');
$password = trim($_POST['password'] ?? '');

if (!$id || empty($fullName) || empty($email) || empty($role)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID, name, email, and role are required.']);
    exit();
}

try {
    $userRepo = new UserRepository($conn);

    // Fetch existing
    $user = $userRepo->findById($id);
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit();
    }

    // Check if new email is taken by another user
    if (strtolower($user->email) !== strtolower($email)) {
        $existing = $userRepo->findByEmail($email);
        if ($existing && (int)$existing->id !== $id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Email address is already in use by another user.']);
            exit();
        }
    }

    $user->fullName = $fullName;
    $user->email = $email;
    $user->role = $role;

    $userRepo->update($user);

    // If password is provided, update it too
    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $userRepo->changePassword($id, $hashed);
    }

    echo json_encode([
        'success' => true,
        'message' => 'User updated successfully!',
        'user' => $user->toArray()
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error updating user: ' . $e->getMessage()]);
}
