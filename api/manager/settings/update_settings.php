<?php
/**
 * Rikso Update User Settings API
 * POST /api/manager/settings/update_settings.php
 */

require_once __DIR__ . '/../../../includes/db.php';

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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
    exit();
}

$settingsToSave = $_POST['settings'] ?? [];

// Support raw JSON payload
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
        INSERT INTO user_settings (user_id, setting_key, setting_value) 
        VALUES (:uid, :key, :val) 
        ON DUPLICATE KEY UPDATE setting_value = :val, updated_at = NOW()
    ");

    foreach ($settingsToSave as $key => $val) {
        // Sanitize key name
        $keyClean = preg_replace('/[^a-zA-Z0-9_\-]/', '', $key);
        if (empty($keyClean)) continue;

        $stmtUpsert->execute([
            'uid' => $userId,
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
?>
