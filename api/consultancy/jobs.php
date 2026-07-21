<?php
/**
 * Rikso REST API — Consultancy Jobs
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/ConsultancyRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

$consultancyId = isset($_GET['consultancy_id']) ? (int)$_GET['consultancy_id'] : null;
if (!$consultancyId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Consultancy ID is required']);
    exit();
}

try {
    $consRepo = new ConsultancyRepository($conn);
    $jobs = $consRepo->getJobs($consultancyId);
    echo json_encode(['success' => true, 'data' => $jobs]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error querying jobs: ' . $e->getMessage()]);
}
