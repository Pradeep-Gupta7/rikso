<?php
/**
 * Rikso REST API — Consultancy Billing Management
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

        $invoices = $consRepo->getInvoices($consultancyId);
        echo json_encode(['success' => true, 'data' => $invoices]);
        exit();
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'create' || $action === 'log_invoice') {
            $invoiceNumber = trim($_POST['invoice_number'] ?? '');
            $amount = (float)($_POST['amount'] ?? 0.00);
            $gstAmount = (float)($_POST['gst_amount'] ?? 0.00);
            $dueDate = trim($_POST['due_date'] ?? '');
            $status = trim($_POST['status'] ?? 'unpaid');

            if (!$consultancyId || empty($invoiceNumber) || !$dueDate) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invoice Number, and Due Date are required']);
                exit();
            }

            $consRepo->logInvoice($consultancyId, $invoiceNumber, $amount, $gstAmount, $dueDate, $status);
            echo json_encode(['success' => true, 'message' => 'Invoice generated successfully!']);
            exit();
        }

        if ($action === 'mark_paid' || $action === 'pay_invoice') {
            $invoiceId = isset($_POST['invoice_id']) ? (int)$_POST['invoice_id'] : null;
            if (!$invoiceId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invoice ID is required']);
                exit();
            }

            $consRepo->markInvoicePaid($invoiceId);
            echo json_encode(['success' => true, 'message' => 'Invoice marked as Paid and transaction logged.']);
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
