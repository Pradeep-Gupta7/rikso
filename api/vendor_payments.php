<?php
/**
 * Rikso REST API — Vendor Payout Invoicing and Payments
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
        $payments = $vmsRepo->getPayments();
        echo json_encode(['success' => true, 'data' => $payments]);
        exit();
    }

    $action = trim($_POST['action'] ?? 'create');

    if ($action === 'update_status') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
        $status = trim($_POST['status'] ?? '');

        if (empty($id) || empty($status)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Payment ID and Status are required.']);
            exit();
        }

        $paidAt = ($status === 'Paid') ? date('Y-m-d H:i:s') : null;
        $vmsRepo->updatePaymentStatus($id, $status, $paidAt);

        // Fetch vendor details for notification
        $stmt = $conn->prepare("
            SELECT p.*, v.agency_name, v.user_id AS vendor_user_id 
            FROM vendor_payments p 
            JOIN vendors v ON p.vendor_id = v.id 
            WHERE p.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $payDetails = $stmt->fetch();

        if ($payDetails && $status === 'Paid') {
            $vmsRepo->createNotification(
                $payDetails['vendor_user_id'],
                'Payment Released',
                "Payment of $" . number_format($payDetails['amount'], 2) . " for Invoice '{$payDetails['invoice_number']}' has been released to your agency account."
            );
        }

        echo json_encode(['success' => true, 'message' => "Payment invoice status updated to '{$status}' successfully."]);
        exit();
    }

    // Full Payment Invoice Logging
    $invoiceNumber = trim($_POST['invoice_number'] ?? '');
    $vendorId = isset($_POST['vendor_id']) ? (int)$_POST['vendor_id'] : null;
    $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.00;
    $gstAmount = isset($_POST['gst_amount']) ? (float)$_POST['gst_amount'] : 0.00;
    $status = trim($_POST['status'] ?? 'Pending');
    $dueDate = trim($_POST['due_date'] ?? '');

    if (empty($invoiceNumber) || empty($vendorId) || empty($dueDate) || $amount <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invoice Number, Vendor, Amount, and Due Date are required fields.']);
        exit();
    }

    $vmsRepo->createPayment($invoiceNumber, $vendorId, $amount, $gstAmount, $status, $dueDate);

    echo json_encode(['success' => true, 'message' => 'Vendor payment invoice logged successfully!']);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error processing payment invoice: ' . $e->getMessage()]);
}
