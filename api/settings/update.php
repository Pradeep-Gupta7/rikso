<?php
/**
 * Rikso REST API — POST Update Settings (All Categories)
 */

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

$settingsFile = __DIR__ . '/../../includes/settings.json';

try {
    // Read existing
    $existing = [];
    if (file_exists($settingsFile)) {
        $existing = json_decode(file_get_contents($settingsFile), true) ?? [];
    }

    // Get input parameters
    $type = $_POST['settings_type'] ?? '';

    if ($type === 'system') {
        $existing['website_name']        = trim($_POST['website_name'] ?? '');
        $existing['website_title']       = trim($_POST['website_title'] ?? '');
        $existing['website_keywords']    = trim($_POST['website_keywords'] ?? '');
        $existing['website_description'] = trim($_POST['website_description'] ?? '');
        $existing['author']              = trim($_POST['author'] ?? '');
        $existing['slogan']              = trim($_POST['slogan'] ?? '');
    } elseif ($type === 'website') {
        $existing['banner_title']    = trim($_POST['banner_title'] ?? '');
        $existing['banner_subtitle'] = trim($_POST['banner_subtitle'] ?? '');
        $existing['facebook']        = trim($_POST['facebook'] ?? '');
        $existing['twitter']         = trim($_POST['twitter'] ?? '');
        $existing['linkedin']        = trim($_POST['linkedin'] ?? '');
        $existing['cookie_note']     = trim($_POST['cookie_note'] ?? '');
        $existing['cookie_status']   = trim($_POST['cookie_status'] ?? 'inactive');
        $existing['cookie_policy']   = trim($_POST['cookie_policy'] ?? '');
    } elseif ($type === 'contact') {
        $existing['contact_email']   = trim($_POST['contact_email'] ?? '');
        $existing['contact_phone']   = trim($_POST['contact_phone'] ?? '');
        $existing['contact_address'] = trim($_POST['contact_address'] ?? '');
    } elseif ($type === 'recaptcha') {
        $existing['recaptcha_status']     = trim($_POST['recaptcha_status'] ?? 'inactive');
        $existing['recaptcha_site_key']   = trim($_POST['recaptcha_site_key'] ?? '');
        $existing['recaptcha_secret_key'] = trim($_POST['recaptcha_secret_key'] ?? '');
    } elseif ($type === 'faqs') {
        // We receive FAQs as JSON raw input or form field
        $faqsJson = $_POST['faqs_json'] ?? '[]';
        $existing['faqs'] = json_decode($faqsJson, true) ?? [];
    } elseif ($type === 'logo_upload') {
        // Check for Logo file
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $logoFile = $_FILES['logo'];
            $ext = pathinfo($logoFile['name'], PATHINFO_EXTENSION);
            $logoName = 'logo_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            if (move_uploaded_file($logoFile['tmp_name'], $uploadDir . $logoName)) {
                $existing['logo_url'] = 'uploads/' . $logoName;
            }
        }

        // Check for Favicon file
        if (isset($_FILES['favicon']) && $_FILES['favicon']['error'] === UPLOAD_ERR_OK) {
            $favFile = $_FILES['favicon'];
            $ext = pathinfo($favFile['name'], PATHINFO_EXTENSION);
            $favName = 'favicon_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            if (move_uploaded_file($favFile['tmp_name'], $uploadDir . $favName)) {
                $existing['favicon_url'] = 'uploads/' . $favName;
            }
        }
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid settings type specified.']);
        exit();
    }

    // Save back to JSON
    $success = file_put_contents($settingsFile, json_encode($existing, JSON_PRETTY_PRINT));

    if ($success !== false) {
        echo json_encode([
            'success' => true,
            'message' => 'Settings saved successfully!',
            'settings' => $existing
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed writing configuration to disk.']);
    }

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error updating settings: ' . $e->getMessage()]);
}
