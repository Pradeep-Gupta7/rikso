<?php
/**
 * Rikso REST API — POST Create Vendor
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../repositories/VmsRepository.php';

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
    $agencyName    = trim($_POST['agency_name'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $email         = strtolower(trim($_POST['email'] ?? ''));
    $mobile        = trim($_POST['mobile'] ?? '');
    $address       = trim($_POST['address'] ?? '');
    $gstNumber     = trim($_POST['gst_number'] ?? '');
    $panNumber     = trim($_POST['pan_number'] ?? '');
    $status        = trim($_POST['status'] ?? 'Pending');

    if (empty($agencyName) || empty($contactPerson) || empty($email)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Agency Name, Contact Person, and Email are required fields.']);
        exit();
    }

    $conn->beginTransaction();

    // ── Duplicate Check validations ──────────────────────────────────────────
    // 1. Duplicate Company Name
    $stmt = $conn->prepare("SELECT id FROM vendors WHERE agency_name = :n AND deleted_at IS NULL LIMIT 1");
    $stmt->execute(['n' => $agencyName]);
    if ($stmt->fetchColumn()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'A vendor with this Company Name already exists.']);
        $conn->rollBack();
        exit();
    }

    // 2. Duplicate Email Address
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = :e LIMIT 1");
    $stmt->execute(['e' => $email]);
    if ($stmt->fetchColumn()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'A user with this Email Address already exists.']);
        $conn->rollBack();
        exit();
    }

    // 3. Duplicate Phone/Mobile
    if ($mobile) {
        $stmt = $conn->prepare("SELECT id FROM vendors WHERE mobile = :m AND deleted_at IS NULL LIMIT 1");
        $stmt->execute(['m' => $mobile]);
        if ($stmt->fetchColumn()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'A vendor with this Phone Number already exists.']);
            $conn->rollBack();
            exit();
        }
    }

    // 4. Duplicate GST Number
    if ($gstNumber) {
        $stmt = $conn->prepare("SELECT id FROM vendors WHERE gst_number = :g AND deleted_at IS NULL LIMIT 1");
        $stmt->execute(['g' => $gstNumber]);
        if ($stmt->fetchColumn()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'A vendor with this GST Number already exists.']);
            $conn->rollBack();
            exit();
        }
    }

    // 5. Duplicate PAN Number
    if ($panNumber) {
        $stmt = $conn->prepare("SELECT id FROM vendors WHERE pan_number = :p AND deleted_at IS NULL LIMIT 1");
        $stmt->execute(['p' => $panNumber]);
        if ($stmt->fetchColumn()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'A vendor with this PAN Number already exists.']);
            $conn->rollBack();
            exit();
        }
    }

    // Parse extra metadata fields
    $extra = [
        'alternate_phone'     => trim($_POST['alternate_phone'] ?? ''),
        'city'                => trim($_POST['city'] ?? ''),
        'state'               => trim($_POST['state'] ?? ''),
        'country'             => trim($_POST['country'] ?? ''),
        'postal_code'         => trim($_POST['postal_code'] ?? ''),
        'cin'                 => trim($_POST['cin'] ?? ''),
        'vendor_category'     => trim($_POST['vendor_category'] ?? ''),
        'service_categories'  => is_array($_POST['service_categories'] ?? null) ? implode(',', $_POST['service_categories']) : trim($_POST['service_categories'] ?? ''),
        'industries'          => is_array($_POST['industries'] ?? null) ? implode(',', $_POST['industries']) : trim($_POST['industries'] ?? ''),
        'locations_served'    => is_array($_POST['locations_served'] ?? null) ? implode(',', $_POST['locations_served']) : trim($_POST['locations_served'] ?? ''),
        'team_size'           => trim($_POST['team_size'] ?? ''),
        'years_of_experience' => trim($_POST['years_of_experience'] ?? ''),
        'payment_terms'       => trim($_POST['payment_terms'] ?? ''),
        'bank_details'        => trim($_POST['bank_details'] ?? ''),
        'upi'                 => trim($_POST['upi'] ?? ''),
        'website'             => trim($_POST['website'] ?? ''),
        'logo_path'           => null
    ];

    // Handle Logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $logoDir = __DIR__ . '/../uploads/logos/';
        if (!file_exists($logoDir)) {
            mkdir($logoDir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'svg'])) {
            $logoName = 'logo_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $logoDir . $logoName)) {
                $extra['logo_path'] = 'uploads/logos/' . $logoName;
            }
        }
    }

    $vmsRepo = new VmsRepository($conn);
    $vendorId = $vmsRepo->createVendor($agencyName, $contactPerson, $email, $mobile, $address, $gstNumber, $panNumber, $status, $extra);

    // Audit Log & Timeline Logging
    $sessionUserId = $_SESSION['user_id'] ?? 0;
    $vmsRepo->addTimelineEvent($vendorId, $sessionUserId, 'created', 'Vendor Profile Created');
    $vmsRepo->logAudit($sessionUserId, 'create', 'vendors', $vendorId, null, json_encode($_POST));

    // Handle Initial Document Uploads
    $docTypes = [
        'gst_cert'           => 'GST Certificate',
        'pan_card'           => 'PAN Card',
        'nda'                => 'NDA',
        'agreement'          => 'Agreement',
        'bank_details_doc'   => 'Bank Details',
        'certifications'     => 'Certifications',
        'other_doc'          => 'Other'
    ];

    foreach ($docTypes as $fileKey => $docTypeName) {
        if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
            $docDir = __DIR__ . '/../uploads/documents/';
            if (!file_exists($docDir)) {
                mkdir($docDir, 0777, true);
            }
            $origName = $_FILES[$fileKey]['name'];
            $fileSize = $_FILES[$fileKey]['size'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $newName = 'doc_' . $fileKey . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            
            if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $docDir . $newName)) {
                $relPath = 'uploads/documents/' . $newName;
                $expiryDate = !empty($_POST[$fileKey . '_expiry']) ? $_POST[$fileKey . '_expiry'] : null;
                $vmsRepo->addDocument($vendorId, $sessionUserId, $docTypeName, $relPath, $origName, $fileSize, $expiryDate);
                $vmsRepo->addTimelineEvent($vendorId, $sessionUserId, 'document_uploaded', "Uploaded Document: $docTypeName");
            }
        }
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Vendor created successfully!',
        'data' => ['id' => $vendorId]
    ]);
} catch (\Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error creating vendor: ' . $e->getMessage()]);
}

