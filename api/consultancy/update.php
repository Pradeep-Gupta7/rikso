<?php
/**
 * Rikso REST API — POST/PUT Update Consultancy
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
    $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID is required for updates']);
        exit();
    }

    $consRepo = new ConsultancyRepository($conn);
    $cons = $consRepo->findById($id);

    if (!$cons) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Consultancy not found']);
        exit();
    }

    // Check if updating only status or specific fields
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $status = $_POST['status'] ?? 'Active';
        $consRepo->updateStatus($id, $status);
        echo json_encode(['success' => true, 'message' => 'Status updated successfully!']);
        exit();
    }

    // Normal profile update
    $cons->name = trim($_POST['name'] ?? $cons->name);
    $cons->ownerName = trim($_POST['owner_name'] ?? $cons->ownerName);
    $cons->mobile = trim($_POST['mobile'] ?? $cons->mobile);
    $cons->address = trim($_POST['address'] ?? $cons->address);
    $cons->gstNumber = trim($_POST['gst_number'] ?? $cons->gstNumber);
    $cons->website = trim($_POST['website'] ?? $cons->website);
    $cons->status = trim($_POST['status'] ?? $cons->status);

    // Custom profile enhancements (PAN, bank details)
    if (isset($_POST['pan_number'])) {
        $cons->panNumber = trim($_POST['pan_number']);
    }
    if (isset($_POST['bank_name'])) {
        $cons->bankName = trim($_POST['bank_name']);
    }
    if (isset($_POST['account_no'])) {
        $cons->accountNo = trim($_POST['account_no']);
    }
    if (isset($_POST['ifsc_code'])) {
        $cons->ifscCode = trim($_POST['ifsc_code']);
    }

    $cons->credits = isset($_POST['credits']) ? (int)$_POST['credits'] : $cons->credits;
    $cons->resumeCredits = isset($_POST['resume_credits']) ? (int)$_POST['resume_credits'] : $cons->resumeCredits;
    $cons->jobCredits = isset($_POST['job_credits']) ? (int)$_POST['job_credits'] : $cons->jobCredits;
    $cons->unlockCredits = isset($_POST['unlock_credits']) ? (int)$_POST['unlock_credits'] : $cons->unlockCredits;
    $cons->seatsPurchased = isset($_POST['seats_purchased']) ? (int)$_POST['seats_purchased'] : $cons->seatsPurchased;

    $cons->paymentType = trim($_POST['payment_type'] ?? $cons->paymentType);
    $cons->payoutRate = isset($_POST['payout_rate']) ? (float)$_POST['payout_rate'] : $cons->payoutRate;
    $cons->paymentCycle = trim($_POST['payment_cycle'] ?? $cons->paymentCycle);

    $cons->assignedManagerId = !empty($_POST['assigned_manager_id']) ? (int)$_POST['assigned_manager_id'] : $cons->assignedManagerId;
    $cons->assignedRecruiterId = !empty($_POST['assigned_recruiter_id']) ? (int)$_POST['assigned_recruiter_id'] : $cons->assignedRecruiterId;

    // Logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../uploads/logos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $fileName = 'logo_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . $fileName)) {
            $cons->logoPath = 'uploads/logos/' . $fileName;
        }
    }

    $consRepo->update($cons);

    echo json_encode([
        'success' => true,
        'message' => 'Consultancy updated successfully!'
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error updating consultancy: ' . $e->getMessage()]);
}
