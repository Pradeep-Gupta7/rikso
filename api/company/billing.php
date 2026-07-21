<?php
/**
 * Rikso REST API — Company Invoicing & Billing
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/CompanyRepository.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

try {
    $companyRepo = new CompanyRepository($conn);

    if ($method === 'GET') {
        $companyId = isset($_GET['company_id']) ? (int)$_GET['company_id'] : null;
        if (!$companyId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Company ID is required']);
            exit();
        }

        $invoices = $companyRepo->getInvoices($companyId);
        echo json_encode(['success' => true, 'data' => $invoices]);
        exit();
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'mark_paid') {
            $invoiceId = isset($_POST['invoice_id']) ? (int)$_POST['invoice_id'] : null;
            if (!$invoiceId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invoice ID is required']);
                exit();
            }

            $companyRepo->markInvoicePaid($invoiceId);
            echo json_encode(['success' => true, 'message' => 'Invoice marked as PAID and payment transaction logged successfully!']);
            exit();
        }

        // Default: Log new invoice
        $companyId = isset($_POST['company_id']) ? (int)$_POST['company_id'] : null;
        $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.00;
        $gstAmount = isset($_POST['gst_amount']) ? (float)$_POST['gst_amount'] : 0.00;
        $dueDate = $_POST['due_date'] ?? '';

        if (!$companyId || $amount <= 0 || empty($dueDate)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid invoice parameters. Company ID, positive amount, and due date are required.']);
            exit();
        }

        $invoiceNumber = 'INV-CO-' . date('Ymd') . '-' . rand(1000, 9999);
        $companyRepo->logInvoice($companyId, $invoiceNumber, $amount, $gstAmount, $dueDate);
        
        echo json_encode(['success' => true, 'message' => "Invoice logged successfully! Generated reference: $invoiceNumber"]);
        exit();
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
