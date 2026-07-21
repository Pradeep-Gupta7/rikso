<?php
/**
 * Rikso REST API — Vendor Documents Management
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../repositories/VmsRepository.php';

header('Content-Type: application/json; charset=utf-8');

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection offline']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    $vmsRepo = new VmsRepository($conn);
    $sessionUserId = $_SESSION['user_id'] ?? 0;
    $userRole = $_SESSION['role'] ?? 'guest';

    if ($sessionUserId <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
        exit();
    }

    // GET: List documents for a vendor
    if ($method === 'GET') {
        $vendorId = (int)($_GET['vendor_id'] ?? 0);
        if (!$vendorId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing vendor_id parameter.']);
            exit();
        }

        $docs = $vmsRepo->getDocuments($vendorId);
        echo json_encode(['success' => true, 'data' => $docs]);
        exit();
    }

    // POST: Manage uploads, verification, deletion
    if ($method === 'POST') {
        // ── Upload ─────────────────────────────────────────────────────────────
        if ($action === 'upload') {
            $vendorId = (int)($_POST['vendor_id'] ?? 0);
            $docType  = trim($_POST['doc_type'] ?? '');
            $expiry   = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;

            if (!$vendorId || !$docType || !isset($_FILES['file'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
                exit();
            }

            if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'File upload error code: ' . $_FILES['file']['error']]);
                exit();
            }

            $docDir = __DIR__ . '/../uploads/documents/';
            if (!file_exists($docDir)) {
                mkdir($docDir, 0777, true);
            }

            $origName = $_FILES['file']['name'];
            $fileSize = $_FILES['file']['size'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $newName = 'doc_' . time() . '_' . rand(1000, 9999) . '.' . $ext;

            if (move_uploaded_file($_FILES['file']['tmp_name'], $docDir . $newName)) {
                $relPath = 'uploads/documents/' . $newName;
                $vmsRepo->addDocument($vendorId, $sessionUserId, $docType, $relPath, $origName, $fileSize, $expiry);
                $vmsRepo->addTimelineEvent($vendorId, $sessionUserId, 'document_uploaded', "Uploaded Document: $docType");
                $vmsRepo->logAudit($sessionUserId, 'upload_document', 'vendor_documents', $vendorId, null, json_encode(['doc_type' => $docType, 'name' => $origName]));

                echo json_encode(['success' => true, 'message' => 'Document uploaded successfully!']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to save file.']);
            }
            exit();
        }

        // ── Verify ─────────────────────────────────────────────────────────────
        if ($action === 'verify') {
            $docId  = (int)($_POST['id'] ?? 0);
            $status = trim($_POST['status'] ?? 'Pending');

            if (!$docId || !in_array($status, ['Pending', 'Verified', 'Rejected'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid document ID or verification status.']);
                exit();
            }

            // Find vendor_id for logging
            $stmt = $conn->prepare("SELECT vendor_id, doc_type FROM vendor_documents WHERE id = :id");
            $stmt->execute(['id' => $docId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Document not found.']);
                exit();
            }

            $vmsRepo->updateDocumentVerification($docId, $status);
            $vmsRepo->addTimelineEvent($doc['vendor_id'], $sessionUserId, 'updated', "Document '{$doc['doc_type']}' marked as $status");
            $vmsRepo->logAudit($sessionUserId, 'verify_document', 'vendor_documents', $docId, null, json_encode(['status' => $status]));

            echo json_encode(['success' => true, 'message' => "Document verification marked as '{$status}'."]);
            exit();
        }

        // ── Delete ─────────────────────────────────────────────────────────────
        if ($action === 'delete') {
            $docId = (int)($_POST['id'] ?? 0);
            if (!$docId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Missing document ID.']);
                exit();
            }

            $stmt = $conn->prepare("SELECT vendor_id, doc_type, file_path FROM vendor_documents WHERE id = :id");
            $stmt->execute(['id' => $docId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Document not found.']);
                exit();
            }

            // Delete database row
            $vmsRepo->deleteDocument($docId);

            // Remove file from disk if it exists
            $fullPath = __DIR__ . '/../' . $doc['file_path'];
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }

            $vmsRepo->addTimelineEvent($doc['vendor_id'], $sessionUserId, 'updated', "Removed Document: {$doc['doc_type']}");
            $vmsRepo->logAudit($sessionUserId, 'delete_document', 'vendor_documents', $docId, json_encode($doc), null);

            echo json_encode(['success' => true, 'message' => 'Document deleted successfully!']);
            exit();
        }
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Action/Method not allowed.']);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
