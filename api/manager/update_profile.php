<?php
/**
 * Rikso Profile Update API
 * POST /api/manager/update_profile.php
 */

require_once __DIR__ . '/../../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

// Ensure user is logged in
$userId = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;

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
$fullName    = trim($_POST['full_name'] ?? '');
$email       = trim($_POST['email'] ?? '');
$companyName = trim($_POST['company_name'] ?? '');
$website     = trim($_POST['website'] ?? '');
$companySize = trim($_POST['company_size'] ?? '');
$industry    = trim($_POST['industry'] ?? '');
$password    = trim($_POST['password'] ?? '');

// Simple validations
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

    // 1. Update users table
    if (!empty($password)) {
        $newHash = password_hash($password, PASSWORD_BCRYPT);
        $stmtUser = $conn->prepare("UPDATE users SET full_name = :full_name, email = :email, password_hash = :hash, updated_at = NOW() WHERE id = :id");
        $stmtUser->execute([
            'full_name' => $fullName,
            'email'     => $email,
            'hash'      => $newHash,
            'id'        => $userId
        ]);
    } else {
        $stmtUser = $conn->prepare("UPDATE users SET full_name = :full_name, email = :email, updated_at = NOW() WHERE id = :id");
        $stmtUser->execute([
            'full_name' => $fullName,
            'email'     => $email,
            'id'        => $userId
        ]);
    }

    // Update session variables
    $_SESSION['email'] = $email;
    $_SESSION['full_name'] = $fullName;

    // 2. Manage companies table
    $stmtComp = $conn->prepare("SELECT id FROM companies WHERE user_id = :uid LIMIT 1");
    $stmtComp->execute(['uid' => $userId]);
    $companyId = $stmtComp->fetchColumn();

    if ($companyId) {
        // Update existing company
        $stmtUpdateComp = $conn->prepare("UPDATE companies SET company_name = :name, website = :website, company_size = :size, industry = :industry, updated_at = NOW() WHERE id = :id");
        $stmtUpdateComp->execute([
            'name'     => $companyName ? $companyName : 'My Company',
            'website'  => $website,
            'size'     => $companySize,
            'industry' => $industry,
            'id'       => $companyId
        ]);
    } else {
        // Insert new company
        $stmtInsertComp = $conn->prepare("INSERT INTO companies (user_id, company_name, website, company_size, industry) VALUES (:uid, :name, :website, :size, :industry)");
        $stmtInsertComp->execute([
            'uid'      => $userId,
            'name'     => $companyName ? $companyName : 'My Company',
            'website'  => $website,
            'size'     => $companySize,
            'industry' => $industry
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
