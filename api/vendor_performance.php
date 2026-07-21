<?php
/**
 * Rikso REST API — GET Vendor Performance Metrics
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../repositories/VmsRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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
    $vmsRepo = new VmsRepository($conn);
    $performance = $vmsRepo->getVendorPerformance();
    echo json_encode([
        'success' => true,
        'data' => $performance
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error querying performance metrics: ' . $e->getMessage()]);
}
