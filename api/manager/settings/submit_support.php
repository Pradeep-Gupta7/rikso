<?php
/**
 * Rikso Submit Support Ticket API
 * POST /api/manager/settings/submit_support.php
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

$type    = trim($_POST['type'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if (empty($type) || empty($subject) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'All fields (type, subject, message) are required.']);
    exit();
}

$allowedTypes = ['support', 'bug', 'feedback'];
if (!in_array($type, $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid ticket type selected.']);
    exit();
}

try {
    $stmt = $conn->prepare("INSERT INTO support_requests (user_id, type, subject, message, status) VALUES (:uid, :type, :subject, :msg, 'open')");
    $stmt->execute([
        'uid'     => $userId,
        'type'    => $type,
        'subject' => $subject,
        'msg'     => $message
    ]);

    echo json_encode(['success' => true, 'message' => 'Your support ticket has been submitted successfully. Our team will review it shortly.']);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error while submitting support ticket: ' . $e->getMessage()]);
}
?>
