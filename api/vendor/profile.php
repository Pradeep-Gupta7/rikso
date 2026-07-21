<?php
/**
 * Rikso — Vendor Profile Update API
 * POST: all agency, tax, financial, and stats fields + logo file upload
 */
require_once __DIR__ . '/../../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database offline']);
    exit;
}

try {
    $vendorId           = isset($_POST['vendor_id']) ? (int)$_POST['vendor_id'] : 0;
    $agencyName         = trim($_POST['agency_name'] ?? '');
    $contactName        = trim($_POST['contact_person'] ?? '');
    $mobile             = trim($_POST['mobile'] ?? '');
    $alternatePhone     = trim($_POST['alternate_phone'] ?? '');
    $address            = trim($_POST['address'] ?? '');
    $city               = trim($_POST['city'] ?? '');
    $state              = trim($_POST['state'] ?? '');
    $country            = trim($_POST['country'] ?? '');
    $postalCode         = trim($_POST['postal_code'] ?? '');
    $website            = trim($_POST['website'] ?? '');
    $gstNumber          = trim($_POST['gst_number'] ?? '');
    $panNumber          = trim($_POST['pan_number'] ?? '');
    $cin                = trim($_POST['cin'] ?? '');
    $vendorCategory     = trim($_POST['vendor_category'] ?? '');
    $serviceCategories  = trim($_POST['service_categories'] ?? '');
    $industries         = trim($_POST['industries'] ?? '');
    $locationsServed    = trim($_POST['locations_served'] ?? '');
    $teamSize           = !empty($_POST['team_size']) ? (int)$_POST['team_size'] : null;
    $yearsExperience    = !empty($_POST['years_of_experience']) ? (int)$_POST['years_of_experience'] : null;
    $paymentTerms       = trim($_POST['payment_terms'] ?? '');
    $bankDetails        = trim($_POST['bank_details'] ?? '');
    $upi                = trim($_POST['upi'] ?? '');
    $newPassword        = trim($_POST['new_password'] ?? '');
    $confirmPass        = trim($_POST['confirm_password'] ?? '');

    if (!$vendorId || empty($agencyName) || empty($contactName)) {
        echo json_encode(['success' => false, 'message' => 'Agency name and contact person are required.']);
        exit;
    }

    // Fetch current vendor to get user_id & current logo
    $stmtV = $conn->prepare("SELECT user_id, logo_path FROM vendors WHERE id = :id");
    $stmtV->execute(['id' => $vendorId]);
    $vendorRow = $stmtV->fetch(PDO::FETCH_ASSOC);

    if (!$vendorRow) {
        echo json_encode(['success' => false, 'message' => 'Vendor not found.']);
        exit;
    }
    $userId = $vendorRow['user_id'];
    $logoPath = $vendorRow['logo_path'];

    // Handle logo file upload if present
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../uploads/logos/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $fileTmp = $_FILES['logo']['tmp_name'];
        $fileName = $_FILES['logo']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $newFileName = md5(time() . $fileName) . '.' . $ext;
            if (move_uploaded_file($fileTmp, $uploadDir . $newFileName)) {
                $logoPath = 'uploads/logos/' . $newFileName;
            }
        }
    }

    // Update vendors table
    $stmtUpdate = $conn->prepare("
        UPDATE vendors
        SET agency_name         = :agency_name,
            contact_person      = :contact_person,
            mobile              = :mobile,
            alternate_phone     = :alternate_phone,
            address             = :address,
            city                = :city,
            state               = :state,
            country             = :country,
            postal_code         = :postal_code,
            website             = :website,
            gst_number          = :gst_number,
            pan_number          = :pan_number,
            cin                 = :cin,
            vendor_category     = :vendor_category,
            service_categories  = :service_categories,
            industries          = :industries,
            locations_served    = :locations_served,
            team_size           = :team_size,
            years_of_experience = :years_of_experience,
            payment_terms       = :payment_terms,
            bank_details        = :bank_details,
            upi                 = :upi,
            logo_path           = :logo_path
        WHERE id = :id
    ");
    $stmtUpdate->execute([
        'agency_name'         => $agencyName,
        'contact_person'      => $contactName,
        'mobile'              => $mobile,
        'alternate_phone'     => $alternatePhone,
        'address'             => $address,
        'city'                => $city,
        'state'               => $state,
        'country'             => $country,
        'postal_code'         => $postalCode,
        'website'             => $website,
        'gst_number'          => $gstNumber,
        'pan_number'          => $panNumber,
        'cin'                 => $cin,
        'vendor_category'     => $vendorCategory,
        'service_categories'  => $serviceCategories,
        'industries'          => $industries,
        'locations_served'    => $locationsServed,
        'team_size'           => $teamSize,
        'years_of_experience' => $yearsExperience,
        'payment_terms'       => $paymentTerms,
        'bank_details'        => $bankDetails,
        'upi'                 => $upi,
        'logo_path'           => $logoPath,
        'id'                  => $vendorId,
    ]);

    // Update full_name in users
    $stmtUser = $conn->prepare("UPDATE users SET full_name = :name WHERE id = :id");
    $stmtUser->execute(['name' => $contactName, 'id' => $userId]);

    // Update password if provided
    if (!empty($newPassword)) {
        if ($newPassword !== $confirmPass) {
            echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
            exit;
        }
        if (strlen($newPassword) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
            exit;
        }
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmtPw = $conn->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
        $stmtPw->execute(['hash' => $hash, 'id' => $userId]);
    }

    echo json_encode(['success' => true, 'message' => 'Profile updated successfully!']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
