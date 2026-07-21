<?php
/**
 * Rikso REST API — POST/PUT Update Vendor Details & Status
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../repositories/VmsRepository.php';

header('Content-Type: application/json; charset=utf-8');

// Accept both POST (with custom method override or standard field) or PUT
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST' && $method !== 'PUT') {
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
    // Parse input parameters
    $id = isset($_POST['id']) ? (int)$_POST['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : null);
    
    // If PUT method, parse raw input stream
    if ($method === 'PUT') {
        parse_str(file_get_contents("php://input"), $putVars);
        $id = $id ?? (isset($putVars['id']) ? (int)$putVars['id'] : null);
        $_POST = array_merge($_POST, $putVars);
    }

    if (empty($id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Vendor ID is required for updates.']);
        exit();
    }

    $vmsRepo = new VmsRepository($conn);
    $existingVendor = $vmsRepo->getVendorById($id);

    if (!$existingVendor) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Vendor not found.']);
        exit();
    }

    $sessionUserId = $_SESSION['user_id'] ?? 0;

    // Check if it is a simple status change or full update
    if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
        $status = trim($_POST['status'] ?? '');
        if (empty($status)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Status value is required.']);
            exit();
        }

        $vmsRepo->updateVendorStatus($id, $status);

        // Timeline Logging & Audit Log
        $vmsRepo->addTimelineEvent($id, $sessionUserId, 'status_changed', "Status updated to: $status");
        $vmsRepo->logAudit($sessionUserId, 'update_status', 'vendors', $id, json_encode(['status' => $existingVendor['status']]), json_encode(['status' => $status]));

        // Generate Notifications based on Status transitions
        $notifyTitle = '';
        $notifyMsg = '';
        if ($status === 'Approved') {
            $notifyTitle = 'Vendor Profile Approved';
            $notifyMsg = "Congratulations! Your Rikso Vendor account for '{$existingVendor['agency_name']}' has been approved by the Admin.";
        } elseif ($status === 'Rejected') {
            $notifyTitle = 'Vendor Profile Rejected';
            $notifyMsg = "We regret to inform you that your vendor account request has been rejected. Please contact support.";
        } elseif ($status === 'Suspended') {
            $notifyTitle = 'Vendor Profile Suspended';
            $notifyMsg = "Your vendor association has been suspended. Please reach out to your Account Manager.";
        }

        if (!empty($notifyTitle) && !empty($existingVendor['user_id'])) {
            $vmsRepo->createNotification($existingVendor['user_id'], $notifyTitle, $notifyMsg);
        }

        echo json_encode([
            'success' => true,
            'message' => "Vendor status updated to '{$status}' successfully."
        ]);
        exit();
    }

    // Full Details Update
    $agencyName    = trim($_POST['agency_name'] ?? $existingVendor['agency_name']);
    $contactPerson = trim($_POST['contact_person'] ?? $existingVendor['contact_person']);
    $mobile        = trim($_POST['mobile'] ?? $existingVendor['mobile']);
    $address       = trim($_POST['address'] ?? $existingVendor['address']);
    $gstNumber     = trim($_POST['gst_number'] ?? $existingVendor['gst_number']);
    $panNumber     = trim($_POST['pan_number'] ?? $existingVendor['pan_number']);
    $status        = trim($_POST['status'] ?? $existingVendor['status']);
    $rating        = isset($_POST['rating']) ? (float)$_POST['rating'] : (float)$existingVendor['rating'];

    // Parse extra metadata fields
    $extra = [
        'alternate_phone'     => trim($_POST['alternate_phone'] ?? $existingVendor['alternate_phone'] ?? ''),
        'city'                => trim($_POST['city'] ?? $existingVendor['city'] ?? ''),
        'state'               => trim($_POST['state'] ?? $existingVendor['state'] ?? ''),
        'country'             => trim($_POST['country'] ?? $existingVendor['country'] ?? ''),
        'postal_code'         => trim($_POST['postal_code'] ?? $existingVendor['postal_code'] ?? ''),
        'cin'                 => trim($_POST['cin'] ?? $existingVendor['cin'] ?? ''),
        'vendor_category'     => trim($_POST['vendor_category'] ?? $existingVendor['vendor_category'] ?? ''),
        'service_categories'  => is_array($_POST['service_categories'] ?? null) ? implode(',', $_POST['service_categories']) : trim($_POST['service_categories'] ?? $existingVendor['service_categories'] ?? ''),
        'industries'          => is_array($_POST['industries'] ?? null) ? implode(',', $_POST['industries']) : trim($_POST['industries'] ?? $existingVendor['industries'] ?? ''),
        'locations_served'    => is_array($_POST['locations_served'] ?? null) ? implode(',', $_POST['locations_served']) : trim($_POST['locations_served'] ?? $existingVendor['locations_served'] ?? ''),
        'team_size'           => trim($_POST['team_size'] ?? $existingVendor['team_size'] ?? ''),
        'years_of_experience' => trim($_POST['years_of_experience'] ?? $existingVendor['years_of_experience'] ?? ''),
        'payment_terms'       => trim($_POST['payment_terms'] ?? $existingVendor['payment_terms'] ?? ''),
        'bank_details'        => trim($_POST['bank_details'] ?? $existingVendor['bank_details'] ?? ''),
        'upi'                 => trim($_POST['upi'] ?? $existingVendor['upi'] ?? ''),
        'website'             => trim($_POST['website'] ?? $existingVendor['website'] ?? ''),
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

    $vmsRepo->updateVendor($id, $agencyName, $contactPerson, $mobile, $address, $gstNumber, $panNumber, $status, $rating, $extra);

    // Audit trail & timeline event logging
    $vmsRepo->addTimelineEvent($id, $sessionUserId, 'updated', 'Vendor profile details updated');
    $vmsRepo->logAudit($sessionUserId, 'update', 'vendors', $id, json_encode($existingVendor), json_encode(array_merge($existingVendor, $_POST)));

    echo json_encode([
        'success' => true,
        'message' => 'Vendor details updated successfully!'
    ]);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error updating vendor: ' . $e->getMessage()]);
}

