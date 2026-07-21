<?php
/**
 * Rikso REST API — GET Consultancy Details
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/ConsultancyRepository.php';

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
    $consRepo = new ConsultancyRepository($conn);
    $cons = $consRepo->findById($id);

    if ($cons) {
        $data = array_merge($cons->toArray(), [
            'manager_name' => $cons->managerName,
            'recruiter_name' => $cons->recruiterName,
            'recruiters_count' => $cons->recruitersCount,
            'active_jobs_count' => $cons->activeJobsCount,
            'closed_jobs_count' => $cons->closedJobsCount,
            'draft_jobs_count' => $cons->draftJobsCount,
            'total_jobs_count' => $cons->totalJobsCount,
            'clients_count' => $cons->clientsCount,
            'candidates_count' => $cons->candidatesCount,
            'placements_count' => $cons->placementsCount,
            'plan_name' => $cons->planName,
            'subscription_expiry' => $cons->subscriptionExpiry
        ]);
        echo json_encode(['success' => true, 'data' => $data]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Consultancy not found']);
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error fetching details: ' . $e->getMessage()]);
}
