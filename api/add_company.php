<?php
/**
 * Rikso REST API — Add Company Form Handler
 * Validates, handles file uploads, connects or creates employer accounts, and saves company profiles.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../repositories/CompanyRepository.php';
require_once __DIR__ . '/../repositories/UserRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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
    // 1. Parse and sanitize input data
    $companyName = trim($_POST['company_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $companyDescription = trim($_POST['company_description'] ?? '');
    $recruiterDescription = trim($_POST['recruiter_description'] ?? '');
    $gstNo = trim($_POST['gst_no'] ?? '');
    
    $assignedManagerId = !empty($_POST['assigned_manager_id']) ? (int)$_POST['assigned_manager_id'] : null;
    $assignedRecruiterId = !empty($_POST['assigned_recruiter_id']) ? (int)$_POST['assigned_recruiter_id'] : null;
    
    $status = trim($_POST['status'] ?? 'Inactive');
    $industry = trim($_POST['industry'] ?? '');
    $paymentType = trim($_POST['payment_type'] ?? 'Percentage');
    $payoutRate = !empty($_POST['payout_rate']) ? (float)$_POST['payout_rate'] : 0.00;
    $paymentCycle = trim($_POST['payment_cycle'] ?? '30 Days');

    // 2. Validate required inputs
    if (empty($companyName)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Company Name is required.']);
        exit();
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'A valid Email ID is required.']);
        exit();
    }

    // Begin Transaction to keep user creation and company profile insertion atomic
    $conn->beginTransaction();

    $userRepo = new UserRepository($conn);
    $companyRepo = new CompanyRepository($conn);

    // 3. Resolve or Create User profile
    $user = $userRepo->findByEmail($email);
    if ($user) {
        $userId = $user->id;
    } else {
        // Create a new employer account
        $newUser = new User([
            'full_name' => $companyName,
            'email' => $email,
            'password_hash' => password_hash('WelcomeRikso2026!', PASSWORD_BCRYPT),
            'role' => 'employer'
        ]);
        $newUser = $userRepo->create($newUser);
        $userId = $newUser->id;
    }

    // 4. File uploads management
    $logoPath = null;
    $gstCertificatePath = null;

    // Define upload directories
    $uploadDirBase = __DIR__ . '/../uploads/';
    $logoDir = $uploadDirBase . 'logos/';
    $certDir = $uploadDirBase . 'certificates/';

    // Ensure upload directories exist
    if (!file_exists($uploadDirBase)) {
        mkdir($uploadDirBase, 0755, true);
    }
    if (!file_exists($logoDir)) {
        mkdir($logoDir, 0755, true);
    }
    if (!file_exists($certDir)) {
        mkdir($certDir, 0755, true);
    }

    // Handle Company Logo
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['logo']['tmp_name'];
        $fileName = $_FILES['logo']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $destPath = $logoDir . $newFileName;
            
            if (move_uploaded_file($fileTmpPath, $destPath)) {
                $logoPath = 'uploads/logos/' . $newFileName;
            }
        }
    }

    // Handle GST Certificate
    if (isset($_FILES['gst_certificate']) && $_FILES['gst_certificate']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['gst_certificate']['tmp_name'];
        $fileName = $_FILES['gst_certificate']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $destPath = $certDir . $newFileName;
            
            if (move_uploaded_file($fileTmpPath, $destPath)) {
                $gstCertificatePath = 'uploads/certificates/' . $newFileName;
            }
        }
    }

    // 5. Save Company details
    $company = new Company([
        'user_id' => $userId,
        'company_name' => $companyName,
        'website' => $website,
        'company_size' => 'Medium', // Default size
        'industry' => $industry,
        'is_verified' => ($status === 'Active') ? 1 : 0,
        'credits' => 0,
        'address' => $address,
        'email' => $email,
        'phone' => $phone,
        'location' => $location,
        'company_description' => $companyDescription,
        'recruiter_description' => $recruiterDescription,
        'logo_path' => $logoPath,
        'gst_no' => $gstNo,
        'gst_certificate_path' => $gstCertificatePath,
        'assigned_manager_id' => $assignedManagerId,
        'assigned_recruiter_id' => $assignedRecruiterId,
        'status' => $status,
        'payment_type' => $paymentType,
        'payout_rate' => $payoutRate,
        'payment_cycle' => $paymentCycle
    ]);

    $companyRepo->create($company);

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Company created successfully!',
        'data' => [
            'id' => $company->id,
            'company_name' => $company->companyName
        ]
    ]);

} catch (\Exception $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error saving company: ' . $e->getMessage()
    ]);
}
