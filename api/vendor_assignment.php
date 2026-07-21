<?php
/**
 * Rikso REST API — Vendor Job Assignment
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../repositories/VmsRepository.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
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
    $vmsRepo = new VmsRepository($conn);

    if ($method === 'GET') {
        $assignments = $vmsRepo->getJobAssignments();
        echo json_encode(['success' => true, 'data' => $assignments]);
        exit();
    }

    $action = trim($_POST['action'] ?? 'create');

    if ($action === 'delete') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
        if (empty($id)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Assignment ID is required for deletion.']);
            exit();
        }
        $vmsRepo->deleteJobAssignment($id);
        echo json_encode(['success' => true, 'message' => 'Job assignment removed successfully!']);
        exit();
    }

    if ($action === 'update_status') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
        $status = trim($_POST['status'] ?? 'Open');
        if (empty($id)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Assignment ID is required.']);
            exit();
        }
        $vmsRepo->updateJobAssignmentStatus($id, $status);
        echo json_encode(['success' => true, 'message' => "Job assignment status updated to '{$status}' successfully!"]);
        exit();
    }

    $vendorId = isset($_POST['vendor_id']) ? (int)$_POST['vendor_id'] : null;
    $jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;
    $companyId = isset($_POST['company_id']) ? (int)$_POST['company_id'] : null;
    $priority = trim($_POST['priority'] ?? 'Medium');
    $status = trim($_POST['status'] ?? 'Open');

    if (empty($vendorId) || empty($jobId)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Vendor ID and Job ID are required.']);
        exit();
    }

    $vmsRepo->assignJob($vendorId, $jobId, $companyId, $priority, $status);

    // Notify the vendor of job assignment
    $stmt = $conn->prepare("SELECT agency_name, user_id FROM vendors WHERE id = :id");
    $stmt->execute(['id' => $vendorId]);
    $vendorDetails = $stmt->fetch();

    $stmtJob = $conn->prepare("SELECT job_title FROM jobs WHERE id = :id");
    $stmtJob->execute(['id' => $jobId]);
    $jobTitle = $stmtJob->fetchColumn();

    if ($vendorDetails && $jobTitle) {
        $vmsRepo->createNotification(
            $vendorDetails['user_id'],
            'New Job Assigned',
            "Your agency '{$vendorDetails['agency_name']}' has been assigned a new job opening: '{$jobTitle}' with {$priority} priority."
        );
    }

    echo json_encode(['success' => true, 'message' => 'Job assigned to vendor successfully!']);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error assigning job: ' . $e->getMessage()]);
}
