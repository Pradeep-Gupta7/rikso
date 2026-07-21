<?php
/**
 * Rikso REST API — GET Company Details
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/CompanyRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID is required']);
    exit();
}

try {
    $companyRepo = new CompanyRepository($conn);
    $company = $companyRepo->findById($id);

    if ($company) {
        $data = array_merge($company->toArray(), [
            'manager_name' => $company->managerName,
            'recruiter_name' => $company->recruiterName,
            'active_jobs_count' => $company->activeJobsCount,
            'closed_jobs_count' => $company->closedJobsCount,
            'on_hold_jobs_count' => $company->onHoldJobsCount,
            'total_jobs_count' => $company->totalJobsCount,
            'applications_count' => $company->applicationsCount
        ]);
        echo json_encode(['success' => true, 'data' => $data]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Company not found']);
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error fetching details: ' . $e->getMessage()]);
}
