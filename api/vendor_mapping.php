<?php
/**
 * Rikso REST API — Vendor Client Mapping
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../repositories/VmsRepository.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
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

    if ($method === 'GET') {
        $mappings = $vmsRepo->getClientMappings();
        echo json_encode(['success' => true, 'data' => $mappings]);
        exit();
    }

    $action = trim($_POST['action'] ?? 'create');

    if ($action === 'delete') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
        if (empty($id)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Mapping ID is required for deletion.']);
            exit();
        }
        $vmsRepo->deleteClientMapping($id);
        echo json_encode(['success' => true, 'message' => 'Client mapping removed successfully!']);
        exit();
    }

    $vendorId = isset($_POST['vendor_id']) ? (int)$_POST['vendor_id'] : null;
    $companyId = isset($_POST['company_id']) ? (int)$_POST['company_id'] : null;
    $consultancyId = isset($_POST['consultancy_id']) ? (int)$_POST['consultancy_id'] : null;
    $status = trim($_POST['status'] ?? 'active');

    if (empty($vendorId) || (empty($companyId) && empty($consultancyId))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Vendor ID and at least one Client (Company or Consultancy) are required.']);
        exit();
    }

    $vmsRepo->mapClient($vendorId, $companyId, $consultancyId, $status);

    echo json_encode(['success' => true, 'message' => 'Vendor mapped to client successfully!']);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error mapping vendor to client: ' . $e->getMessage()]);
}
