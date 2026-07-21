<?php
/**
 * Rikso REST API — POST/PUT Update Company
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/CompanyRepository.php';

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

    $companyRepo = new CompanyRepository($conn);
    $company = $companyRepo->findById($id);

    if (!$company) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Company not found']);
        exit();
    }

    // Check if updating only status or specific fields
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $status = $_POST['status'] ?? 'Active';
        $companyRepo->updateStatus($id, $status);
        echo json_encode(['success' => true, 'message' => 'Status updated successfully!']);
        exit();
    }

    // Normal profile update
    $company->companyName = trim($_POST['company_name'] ?? $company->companyName);
    $company->address = trim($_POST['address'] ?? $company->address);
    $company->phone = trim($_POST['phone'] ?? $company->phone);
    $company->location = trim($_POST['location'] ?? $company->location);
    $company->website = trim($_POST['website'] ?? $company->website);
    $company->gstNo = trim($_POST['gst_no'] ?? $company->gstNo);
    $company->industry = trim($_POST['industry'] ?? $company->industry);
    $company->status = trim($_POST['status'] ?? $company->status);
    $company->companyDescription = isset($_POST['company_description']) ? trim($_POST['company_description']) : $company->companyDescription;
    $company->recruiterDescription = isset($_POST['recruiter_description']) ? trim($_POST['recruiter_description']) : $company->recruiterDescription;

    $company->credits = isset($_POST['credits']) ? (int)$_POST['credits'] : $company->credits;
    $company->resume_credits = isset($_POST['resume_credits']) ? (int)$_POST['resume_credits'] : $company->resume_credits;
    $company->job_credits = isset($_POST['job_credits']) ? (int)$_POST['job_credits'] : $company->job_credits;
    $company->unlock_credits = isset($_POST['unlock_credits']) ? (int)$_POST['unlock_credits'] : $company->unlock_credits;
    $company->seats_purchased = isset($_POST['seats_purchased']) ? (int)$_POST['seats_purchased'] : $company->seats_purchased;

    $company->paymentType = trim($_POST['payment_type'] ?? $company->paymentType);
    $company->payoutRate = isset($_POST['payout_rate']) ? (float)$_POST['payout_rate'] : $company->payoutRate;
    $company->paymentCycle = trim($_POST['payment_cycle'] ?? $company->paymentCycle);

    $company->assignedManagerId = !empty($_POST['assigned_manager_id']) ? (int)$_POST['assigned_manager_id'] : null;
    $company->assignedRecruiterId = !empty($_POST['assigned_recruiter_id']) ? (int)$_POST['assigned_recruiter_id'] : null;

    // Handle Company Logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $logoDir = __DIR__ . '/../../uploads/logos/';
        if (!file_exists($logoDir)) {
            mkdir($logoDir, 0755, true);
        }
        $fileName = $_FILES['logo']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $newFileName = md5(time() . $fileName) . '.' . $ext;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $logoDir . $newFileName)) {
            $company->logoPath = 'uploads/logos/' . $newFileName;
        }
    }

    // Handle GST Certificate upload
    if (isset($_FILES['gst_certificate']) && $_FILES['gst_certificate']['error'] === UPLOAD_ERR_OK) {
        $certDir = __DIR__ . '/../../uploads/certificates/';
        if (!file_exists($certDir)) {
            mkdir($certDir, 0755, true);
        }
        $fileName = $_FILES['gst_certificate']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $newFileName = md5(time() . $fileName) . '.' . $ext;
        if (move_uploaded_file($_FILES['gst_certificate']['tmp_name'], $certDir . $newFileName)) {
            $company->gstCertificatePath = 'uploads/certificates/' . $newFileName;
        }
    }

    $companyRepo->update($company);

    echo json_encode([
        'success' => true,
        'message' => 'Company profile updated successfully!'
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error updating company: ' . $e->getMessage()]);
}
