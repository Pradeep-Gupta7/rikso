<?php
/**
 * Rikso REST API — POST/DELETE Delete Company
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/CompanyRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

try {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID is required']);
        exit();
    }

    $companyRepo = new CompanyRepository($conn);
    $companyRepo->delete($id);

    echo json_encode([
        'success' => true,
        'message' => 'Company profile deleted successfully!'
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error deleting company profile: ' . $e->getMessage()]);
}
