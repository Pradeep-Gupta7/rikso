<?php
/**
 * Rikso Settings API
 * POST /api/manager/update_settings.php
 */

require_once __DIR__ . '/../../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

// Ensure user is logged in
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit();
}

// Find company_id
$stmtComp = $conn->prepare("SELECT id FROM companies WHERE user_id = :uid LIMIT 1");
$stmtComp->execute(['uid' => $userId]);
$companyId = $stmtComp->fetchColumn();

// If company doesn't exist, create one to attach settings to
if (!$companyId) {
    try {
        $stmtInsertComp = $conn->prepare("INSERT INTO companies (user_id, company_name) VALUES (:uid, 'My Company')");
        $stmtInsertComp->execute(['uid' => $userId]);
        $companyId = $conn->lastInsertId();
    } catch (\Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to initialize company profile: ' . $e->getMessage()]);
        exit();
    }
}

// Handle GET: retrieve all settings
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmtFetch = $conn->prepare("SELECT setting_key, setting_value FROM company_settings WHERE company_id = :cid");
        $stmtFetch->execute(['cid' => $companyId]);
        $settings = $stmtFetch->fetchAll(PDO::FETCH_KEY_PAIR);
        
        echo json_encode(['success' => true, 'settings' => $settings]);
        exit();
    } catch (\Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to retrieve settings: ' . $e->getMessage()]);
        exit();
    }
}

// Handle POST: update settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settingsToSave = $_POST['settings'] ?? [];
    
    // If sent as JSON
    if (empty($settingsToSave)) {
        $json = json_decode(file_get_contents('php://input'), true);
        $settingsToSave = $json['settings'] ?? [];
    }

    if (!is_array($settingsToSave)) {
        echo json_encode(['success' => false, 'message' => 'Invalid settings payload.']);
        exit();
    }

    try {
        $conn->beginTransaction();

        $stmtUpsert = $conn->prepare("
            INSERT INTO company_settings (company_id, setting_key, setting_value) 
            VALUES (:cid, :key, :val) 
            ON DUPLICATE KEY UPDATE setting_value = :val, updated_at = NOW()
        ");

        foreach ($settingsToSave as $key => $val) {
            // Clean/validate key name
            $keyClean = preg_replace('/[^a-zA-Z0-9_\-]/', '', $key);
            if (empty($keyClean)) continue;

            $stmtUpsert->execute([
                'cid' => $companyId,
                'key' => $keyClean,
                'val' => is_scalar($val) ? (string)$val : json_encode($val)
            ]);
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Settings saved successfully.']);

    } catch (\Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save settings: ' . $e->getMessage()]);
    }
    exit();
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
?>
