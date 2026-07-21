<?php
/**
 * Rikso REST API — Candidate Submissions Management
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

    // List submissions
    if ($method === 'GET') {
        $submissions = $vmsRepo->getSubmissions();
        echo json_encode(['success' => true, 'data' => $submissions]);
        exit();
    }

    // POST: Create or Update Submission Stage
    $action = trim($_POST['action'] ?? 'create');

    if ($action === 'update_stage') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
        $stage = trim($_POST['stage'] ?? '');
        $feedback = trim($_POST['feedback'] ?? '');

        if (empty($id) || empty($stage)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Submission ID and Stage are required.']);
            exit();
        }

        $vmsRepo->updateSubmissionStage($id, $stage, $feedback);

        // Fetch submission details to trigger notifications
        $stmt = $conn->prepare("
            SELECT s.*, v.agency_name, v.user_id AS vendor_user_id 
            FROM vendor_submissions s 
            JOIN vendors v ON s.vendor_id = v.id 
            WHERE s.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $subDetails = $stmt->fetch();

        if ($subDetails && $stage === 'Shortlisted') {
            $vmsRepo->createNotification(
                $subDetails['vendor_user_id'],
                'Candidate Shortlisted',
                "Excellent news! Your candidate '{$subDetails['candidate_name']}' has been shortlisted for the job."
            );
        }

        echo json_encode(['success' => true, 'message' => "Candidate stage updated to '{$stage}' successfully."]);
        exit();
    }
    if ($action === 'delete') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
        if (empty($id)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Submission ID is required for deletion.']);
            exit();
        }
        $vmsRepo->deleteSubmission($id);
        echo json_encode(['success' => true, 'message' => 'Candidate submission removed successfully!']);
        exit();
    }

    // Full Submission Creation
    $vendorId = isset($_POST['vendor_id']) ? (int)$_POST['vendor_id'] : null;
    $jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;
    $candidateName = trim($_POST['candidate_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $feedback = trim($_POST['feedback'] ?? '');
    $candidateId = !empty($_POST['candidate_id']) ? (int)$_POST['candidate_id'] : null;

    if (empty($vendorId) || empty($jobId) || empty($candidateName) || empty($email)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Vendor, Job, Candidate Name, and Email are required fields.']);
        exit();
    }

    // Handle resume upload
    $resumePath = '';
    if (!empty($candidateId)) {
        $stmtCand = $conn->prepare("SELECT resume_path FROM candidates WHERE id = :id");
        $stmtCand->execute(['id' => $candidateId]);
        $resumePath = $stmtCand->fetchColumn() ?: '';
    }
    $uploadDir = __DIR__ . '/../uploads/resumes/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['resume']['tmp_name'];
        $fileName = $_FILES['resume']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        if (in_array($ext, $allowed)) {
            $newFileName = md5(time() . $fileName) . '.' . $ext;
            if (move_uploaded_file($fileTmp, $uploadDir . $newFileName)) {
                $resumePath = 'uploads/resumes/' . $newFileName;
            }
        }
    }

    if (empty($resumePath)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'A valid PDF/DOC resume file is required for submission.']);
        exit();
    }

    $vmsRepo->createSubmission($vendorId, $jobId, $candidateId, $candidateName, $email, $phone, $resumePath, $feedback);

    echo json_encode(['success' => true, 'message' => 'Candidate submission logged successfully!']);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error processing candidate submission: ' . $e->getMessage()]);
}
