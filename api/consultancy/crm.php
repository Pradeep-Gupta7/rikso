<?php
/**
 * Rikso REST API — Consultancy CRM
 * POST/GET/DELETE /api/consultancy/crm.php
 */
require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$consultancyId = $_SESSION['consultancy_id'] ?? $_REQUEST['consultancy_id'] ?? null;

if (!$consultancyId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Consultancy ID is required.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $stmt = $conn->prepare("SELECT * FROM crm_leads WHERE consultancy_id = :cid ORDER BY id DESC");
        $stmt->execute(['cid' => $consultancyId]);
        $leads = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $leads]);
        exit();
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $companyName = trim($_POST['company_name'] ?? '');
            $contactName = trim($_POST['contact_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $status = trim($_POST['status'] ?? 'Lead');
            $leadValue = (float)($_POST['lead_value'] ?? 0.00);
            $notes = trim($_POST['notes'] ?? '');

            if (empty($companyName) || empty($contactName) || empty($email)) {
                echo json_encode(['success' => false, 'message' => 'Company Name, Contact Name, and Email are required.']);
                exit();
            }

            $stmt = $conn->prepare("INSERT INTO crm_leads (consultancy_id, company_name, contact_name, email, phone, status, lead_value, notes) VALUES (:cid, :cname, :contact, :email, :phone, :status, :val, :notes)");
            $stmt->execute([
                'cid' => $consultancyId,
                'cname' => $companyName,
                'contact' => $contactName,
                'email' => $email,
                'phone' => $phone,
                'status' => $status,
                'val' => $leadValue,
                'notes' => $notes
            ]);

            echo json_encode(['success' => true, 'message' => 'Lead created successfully.']);
            exit();
        }

        if ($action === 'update_status') {
            $leadId = (int)($_POST['lead_id'] ?? 0);
            $status = trim($_POST['status'] ?? '');

            if (!$leadId || !$status) {
                echo json_encode(['success' => false, 'message' => 'Lead ID and status are required.']);
                exit();
            }

            $stmt = $conn->prepare("UPDATE crm_leads SET status = :status WHERE id = :id AND consultancy_id = :cid");
            $stmt->execute(['status' => $status, 'id' => $leadId, 'cid' => $consultancyId]);

            echo json_encode(['success' => true, 'message' => 'Lead status updated.']);
            exit();
        }
    }

    if ($method === 'DELETE' || (isset($_POST['_method']) && $_POST['_method'] === 'DELETE')) {
        $leadId = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
        if (!$leadId) {
            echo json_encode(['success' => false, 'message' => 'Lead ID is required.']);
            exit();
        }

        $stmt = $conn->prepare("DELETE FROM crm_leads WHERE id = :id AND consultancy_id = :cid");
        $stmt->execute(['id' => $leadId, 'cid' => $consultancyId]);
        echo json_encode(['success' => true, 'message' => 'Lead deleted.']);
        exit();
    }

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
