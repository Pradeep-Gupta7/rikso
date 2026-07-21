<?php
/**
 * Rikso REST API — POST Create Company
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
    $companyName = trim($_POST['company_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $gstNo = trim($_POST['gst_no'] ?? '');
    $industry = trim($_POST['industry'] ?? 'Software');
    $status = trim($_POST['status'] ?? 'Inactive');
    
    $companyDescription = isset($_POST['company_description']) ? trim($_POST['company_description']) : '';
    $recruiterDescription = isset($_POST['recruiter_description']) ? trim($_POST['recruiter_description']) : '';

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

    if (empty($companyName) || empty($email)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Company Name and Email are required fields.']);
        exit();
    }

    // 1. Check or Create User with 'employer' role
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();
    
    if ($user) {
        $userId = $user['id'];
        // Update role if not already employer/admin
        $stmtRole = $conn->prepare("UPDATE users SET role = 'employer' WHERE id = :id AND role NOT IN ('admin', 'super_admin', 'employer')");
        $stmtRole->execute(['id' => $userId]);
    } else {
        $stmt = $conn->prepare("
            INSERT INTO `users` (`full_name`, `email`, `password_hash`, `role`)
            VALUES (:full_name, :email, :password_hash, 'employer')
        ");
        $stmt->execute([
            'full_name' => $companyName,
            'email' => $email,
            'password_hash' => password_hash('WelcomeRiksoCompany2026!', PASSWORD_BCRYPT)
        ]);
        $userId = $conn->lastInsertId();
    }

    // 2. Handle File Uploads (Logo & GST Certificate)
    $logoPath = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $logoDir = __DIR__ . '/../../uploads/logos/';
        if (!file_exists($logoDir)) {
            mkdir($logoDir, 0755, true);
        }
        $fileName = $_FILES['logo']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $newFileName = md5(time() . $fileName) . '.' . $ext;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $logoDir . $newFileName)) {
            $logoPath = 'uploads/logos/' . $newFileName;
        }
    }

    $gstCertPath = null;
    if (isset($_FILES['gst_certificate']) && $_FILES['gst_certificate']['error'] === UPLOAD_ERR_OK) {
        $certDir = __DIR__ . '/../../uploads/certificates/';
        if (!file_exists($certDir)) {
            mkdir($certDir, 0755, true);
        }
        $fileName = $_FILES['gst_certificate']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $newFileName = md5(time() . $fileName) . '.' . $ext;
        if (move_uploaded_file($_FILES['gst_certificate']['tmp_name'], $certDir . $newFileName)) {
            $gstCertPath = 'uploads/certificates/' . $newFileName;
        }
    }

    // 3. Create Company Record
    $companyRepo = new CompanyRepository($conn);
    
    // Check if company record already exists for this user_id
    $checkStmt = $conn->prepare("SELECT id FROM companies WHERE user_id = :user_id");
    $checkStmt->execute(['user_id' => $userId]);
    $existingCompany = $checkStmt->fetch();
    
    if ($existingCompany) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'A company profile already exists for this email address.']);
        exit();
    }

    $company = new Company([
        'user_id' => $userId,
        'company_name' => $companyName,
        'website' => $website,
        'company_size' => '1-10', // Default sizing
        'industry' => $industry,
        'is_verified' => (strtolower($status) === 'active') ? 1 : 0,
        'credits' => $credits,
        'resume_credits' => $resumeCredits,
        'job_credits' => $jobCredits,
        'unlock_credits' => $unlockCredits,
        'seats_purchased' => $seatsPurchased,
        'address' => $address,
        'email' => $email,
        'phone' => $phone,
        'location' => $location,
        'company_description' => $companyDescription,
        'recruiter_description' => $recruiterDescription,
        'logo_path' => $logoPath,
        'gst_no' => $gstNo,
        'gst_certificate_path' => $gstCertPath,
        'assigned_manager_id' => $assignedManagerId,
        'assigned_recruiter_id' => $assignedRecruiterId,
        'status' => $status,
        'payment_type' => $paymentType,
        'payout_rate' => $payoutRate,
        'payment_cycle' => $paymentCycle
    ]);

    $createdCompany = $companyRepo->create($company);

    echo json_encode([
        'success' => true,
        'message' => 'Company profile created successfully!',
        'data' => ['id' => $createdCompany->id]
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error creating company: ' . $e->getMessage()]);
}
