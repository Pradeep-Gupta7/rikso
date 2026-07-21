<?php
/**
 * Rikso REST API — DELETE Vendor (Soft Delete)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../repositories/VmsRepository.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST' && $method !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection offline']);
    exit();
}

try {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : null);

    if (empty($id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Vendor ID is required for deletion.']);
        exit();
    }

    $vmsRepo = new VmsRepository($conn);
    $vendor = $vmsRepo->getVendorById($id);
    if (!$vendor) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Vendor not found.']);
        exit();
    }

    $sessionUserId = $_SESSION['user_id'] ?? 0;

    // Enforce role permission: Managers cannot delete vendors
    $userRole = $_SESSION['role'] ?? 'guest';
    if ($userRole === 'employer' || $userRole === 'manager') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Managers are not authorized to delete vendors.']);
        exit();
    }

    $vmsRepo->deleteVendor($id);

    // Timeline event & Audit log
    $vmsRepo->addTimelineEvent($id, $sessionUserId, 'status_changed', 'Vendor account deactivated (Soft Deleted)');
    $vmsRepo->logAudit($sessionUserId, 'delete', 'vendors', $id, json_encode($vendor), null);

    echo json_encode([
        'success' => true,
        'message' => 'Vendor deleted successfully!'
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error deleting vendor: ' . $e->getMessage()]);
}

