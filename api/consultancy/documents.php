<?php
/**
 * Rikso REST API — Consultancy Document Management
 * GET/POST /api/consultancy/documents.php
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
        $stmt = $conn->prepare("SELECT * FROM consultancy_documents WHERE consultancy_id = :cid ORDER BY id DESC");
        $stmt->execute(['cid' => $consultancyId]);
        $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $docs]);
        exit();
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'upload') {
            $title = trim($_POST['title'] ?? '');
            $docType = trim($_POST['doc_type'] ?? 'Agreement');

            if (empty($title) || !isset($_FILES['document_file']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'Title and a valid Document File are required.']);
                exit();
            }

            $uploadDir = __DIR__ . '/../../uploads/documents/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $ext = pathinfo($_FILES['document_file']['name'], PATHINFO_EXTENSION);
            $fileName = 'doc_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            
            if (move_uploaded_file($_FILES['document_file']['tmp_name'], $uploadDir . $fileName)) {
                $filePath = 'uploads/documents/' . $fileName;

                $stmt = $conn->prepare("
                    INSERT INTO consultancy_documents (consultancy_id, title, doc_type, file_path) 
                    VALUES (:cid, :title, :dtype, :path)
                ");
                $stmt->execute([
                    'cid' => $consultancyId,
                    'title' => $title,
                    'dtype' => $docType,
                    'path' => $filePath
                ]);

                echo json_encode(['success' => true, 'message' => 'Document uploaded successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file.']);
            }
            exit();
        }

        if ($action === 'delete') {
            $docId = (int)($_POST['id'] ?? 0);
            if (!$docId) {
                echo json_encode(['success' => false, 'message' => 'Document ID is required.']);
                exit();
            }

            // Fetch file path to delete physical file
            $stmtFile = $conn->prepare("SELECT file_path FROM consultancy_documents WHERE id = :id AND consultancy_id = :cid LIMIT 1");
            $stmtFile->execute(['id' => $docId, 'cid' => $consultancyId]);
            $filePath = $stmtFile->fetchColumn();

            if ($filePath) {
                $fullPath = __DIR__ . '/../../' . $filePath;
                if (file_exists($fullPath)) {
                    unlink($fullPath);
                }
            }

            $stmtDelete = $conn->prepare("DELETE FROM consultancy_documents WHERE id = :id AND consultancy_id = :cid");
            $stmtDelete->execute(['id' => $docId, 'cid' => $consultancyId]);

            echo json_encode(['success' => true, 'message' => 'Document deleted.']);
            exit();
        }
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
