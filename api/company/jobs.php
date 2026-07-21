<?php
/**
 * Rikso REST API — Company Jobs List
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/CompanyRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

$companyId = isset($_GET['company_id']) ? (int)$_GET['company_id'] : null;
if (!$companyId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Company ID is required']);
    exit();
}

try {
    $companyRepo = new CompanyRepository($conn);
    $jobs = $companyRepo->getJobs($companyId);
    echo json_encode(['success' => true, 'data' => $jobs]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error querying jobs: ' . $e->getMessage()]);
}
