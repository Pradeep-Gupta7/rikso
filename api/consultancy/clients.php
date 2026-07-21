<?php
/**
 * Rikso REST API — Consultancy Client Management
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/ConsultancyRepository.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    $consRepo = new ConsultancyRepository($conn);
    $consultancyId = $_SESSION['consultancy_id'] ?? $_REQUEST['consultancy_id'] ?? null;

    if ($method === 'GET') {
        if (!$consultancyId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Consultancy ID is required']);
            exit();
        }

        $clients = $consRepo->getClients($consultancyId);
        echo json_encode(['success' => true, 'data' => $clients]);
        exit();
    }

    if ($method === 'POST' || (isset($_POST['_method']) && $_POST['_method'] === 'DELETE')) {
        $action = $_POST['action'] ?? '';
        
        if ($method === 'DELETE' || (isset($_POST['_method']) && $_POST['_method'] === 'DELETE')) {
            $action = 'remove';
        }

        if (!$consultancyId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Consultancy ID is required']);
            exit();
        }

        if ($action === 'assign' || $action === 'create') {
            $companyId = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : null;
            $clientName = trim($_POST['client_name'] ?? '');
            $contactEmail = trim($_POST['contact_email'] ?? '');

            if (!$companyId && empty($clientName)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Please enter client name']);
                exit();
            }

            // Create company profile first if it doesn't exist
            if (!$companyId) {
                $stmtC = $conn->prepare("INSERT INTO companies (company_name, email, industry) VALUES (:cname, :email, :industry)");
                $stmtC->execute([
                    'cname' => $clientName,
                    'email' => $contactEmail,
                    'industry' => $_POST['industry'] ?? 'Technology'
                ]);
                $companyId = $conn->lastInsertId();
            }

            $consRepo->assignClient($consultancyId, $companyId, $clientName, $contactEmail);
            echo json_encode(['success' => true, 'message' => 'Client mapped successfully!']);
            exit();
        }

        if ($action === 'remove') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : null);
            if (!$id) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Mapping ID is required']);
                exit();
            }

            $consRepo->removeClient($id);
            echo json_encode(['success' => true, 'message' => 'Client mapping removed.']);
            exit();
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit();
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
