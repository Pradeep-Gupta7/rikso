<?php
/**
 * Rikso REST API — GET Consultancies
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../repositories/ConsultancyRepository.php';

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
    $consRepo = new ConsultancyRepository($conn);
    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

    if ($id) {
        $cons = $consRepo->findById($id);
        if ($cons) {
            echo json_encode(['success' => true, 'data' => $cons->toArray()]);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Consultancy not found']);
        }
    } else {
        $list = $consRepo->getAll();
        $data = [];
        foreach ($list as $c) {
            $data[] = array_merge($c->toArray(), [
                'recruiters_count' => $c->recruitersCount,
                'active_jobs_count' => $c->activeJobsCount,
                'clients_count' => $c->clientsCount,
                'placements_count' => $c->placementsCount,
                'plan_name' => $c->planName,
                'subscription_expiry' => $c->subscriptionExpiry
            ]);
        }
        echo json_encode(['success' => true, 'data' => $data]);
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error querying consultancies: ' . $e->getMessage()]);
}
