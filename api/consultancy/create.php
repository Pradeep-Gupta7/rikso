<?php
/**
 * Rikso REST API — POST Create Consultancy
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/ConsultancyRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

try {
    $name = trim($_POST['name'] ?? '');
    $ownerName = trim($_POST['owner_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $gstNumber = trim($_POST['gst_number'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $status = trim($_POST['status'] ?? 'Active');

    $credits = (int)($_POST['credits'] ?? 0);
    $resumeCredits = (int)($_POST['resume_credits'] ?? 0);
    $jobCredits = (int)($_POST['job_credits'] ?? 0);
    $unlockCredits = (int)($_POST['unlock_credits'] ?? 0);
    $seatsPurchased = (int)($_POST['seats_purchased'] ?? 1);

    $paymentType = trim($_POST['payment_type'] ?? 'Percentage');
    $payoutRate = (float)($_POST['payout_rate'] ?? 0.00);
    $paymentCycle = trim($_POST['payment_cycle'] ?? '30 Days');
    $assignedManagerId = !empty($_POST['assigned_manager_id']) ? (int)$_POST['assigned_manager_id'] : null;
    $assignedRecruiterId = !empty($_POST['assigned_recruiter_id']) ? (int)$_POST['assigned_recruiter_id'] : null;

    if (empty($name) || empty($email)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Agency Name and Email are required fields.']);
        exit();
    }

    // Logo upload
    $logoPath = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../uploads/logos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $fileName = 'logo_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . $fileName)) {
            $logoPath = 'uploads/logos/' . $fileName;
        }
    }

    $consRepo = new ConsultancyRepository($conn);
    $cons = new Consultancy([
        'name' => $name,
        'owner_name' => $ownerName,
        'email' => $email,
        'mobile' => $mobile,
        'address' => $address,
        'gst_number' => $gstNumber,
        'website' => $website,
        'logo_path' => $logoPath,
        'status' => $status,
        'credits' => $credits,
        'resume_credits' => $resumeCredits,
        'job_credits' => $jobCredits,
        'unlock_credits' => $unlockCredits,
        'seats_purchased' => $seatsPurchased,
        'payment_type' => $paymentType,
        'payout_rate' => $payoutRate,
        'payment_cycle' => $paymentCycle,
        'assigned_manager_id' => $assignedManagerId,
        'assigned_recruiter_id' => $assignedRecruiterId
    ]);

    $id = $consRepo->create($cons);

    echo json_encode([
        'success' => true,
        'message' => 'Consultancy created successfully!',
        'data' => ['id' => $id]
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error creating consultancy: ' . $e->getMessage()]);
}
