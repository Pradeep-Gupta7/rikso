<?php
/**
 * Rikso Recruiter Profile Update API
 * POST /api/recruiter/update_profile.php
 */

require_once __DIR__ . '/../../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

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

// Extract inputs
$fullName       = trim($_POST['full_name']       ?? '');
$email          = trim($_POST['email']           ?? '');
$phone          = trim($_POST['phone']           ?? '');
$specialization = trim($_POST['specialization']  ?? '');
$experience     = trim($_POST['experience']      ?? '');
$location       = trim($_POST['location']        ?? '');
$bio            = trim($_POST['bio']             ?? '');
$password       = trim($_POST['password']        ?? '');

// Validations
if (empty($fullName) || empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Name and Email are required.']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a valid email address.']);
    exit();
}

try {
    $conn->beginTransaction();

    // Check if email is already taken by another user
    $stmtCheck = $conn->prepare("SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1");
    $stmtCheck->execute(['email' => $email, 'id' => $userId]);
    if ($stmtCheck->fetchColumn()) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'The email address is already in use by another account.']);
        exit();
    }

    // Update users table
    if (!empty($password)) {
        $newHash  = password_hash($password, PASSWORD_BCRYPT);
        $stmtUser = $conn->prepare("UPDATE users SET full_name = :full_name, email = :email, password_hash = :hash, updated_at = NOW() WHERE id = :id");
        $stmtUser->execute(['full_name' => $fullName, 'email' => $email, 'hash' => $newHash, 'id' => $userId]);
    } else {
        $stmtUser = $conn->prepare("UPDATE users SET full_name = :full_name, email = :email, updated_at = NOW() WHERE id = :id");
        $stmtUser->execute(['full_name' => $fullName, 'email' => $email, 'id' => $userId]);
    }

    // Update session
    $_SESSION['email']     = $email;
    $_SESSION['full_name'] = $fullName;

    // Upsert recruiter_profiles table (create if not exists)
    // Try to update, then insert
    $stmtProfile = $conn->prepare("SELECT id FROM recruiter_profiles WHERE user_id = :uid LIMIT 1");
    $stmtProfile->execute(['uid' => $userId]);
    $profileId = $stmtProfile->fetchColumn();

    if ($profileId) {
        $stmtUpdateProfile = $conn->prepare("
            UPDATE recruiter_profiles
            SET phone = :phone, specialization = :spec, experience_years = :exp, location = :loc, bio = :bio, updated_at = NOW()
            WHERE user_id = :uid
        ");
        $stmtUpdateProfile->execute([
            'phone' => $phone,
            'spec'  => $specialization,
            'exp'   => $experience,
            'loc'   => $location,
            'bio'   => $bio,
            'uid'   => $userId,
        ]);
    } else {
        $stmtInsertProfile = $conn->prepare("
            INSERT INTO recruiter_profiles (user_id, phone, specialization, experience_years, location, bio)
            VALUES (:uid, :phone, :spec, :exp, :loc, :bio)
        ");
        $stmtInsertProfile->execute([
            'uid'   => $userId,
            'phone' => $phone,
            'spec'  => $specialization,
            'exp'   => $experience,
            'loc'   => $location,
            'bio'   => $bio,
        ]);
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']);

} catch (\Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error while saving profile: ' . $e->getMessage()]);
}
?>
