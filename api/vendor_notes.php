<?php
/**
 * Rikso REST API — Vendor Notes Management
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

    if ($sessionUserId <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
        exit();
    }

    // GET: List notes for a vendor
    if ($method === 'GET') {
        $vendorId = (int)($_GET['vendor_id'] ?? 0);
        if (!$vendorId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing vendor_id parameter.']);
            exit();
        }

        $notes = $vmsRepo->getNotes($vendorId);
        echo json_encode(['success' => true, 'data' => $notes]);
        exit();
    }

    // POST: Add or delete note
    if ($method === 'POST') {
        // ── Add Note ───────────────────────────────────────────────────────────
        if ($action === 'add') {
            $vendorId = (int)($_POST['vendor_id'] ?? 0);
            $noteText = trim($_POST['note_text'] ?? '');

            if (!$vendorId || !$noteText) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Missing vendor ID or note text.']);
                exit();
            }

            $vmsRepo->addNote($vendorId, $sessionUserId, $noteText);
            $vmsRepo->addTimelineEvent($vendorId, $sessionUserId, 'note_added', 'Added internal note');
            $vmsRepo->logAudit($sessionUserId, 'add_note', 'vendor_notes', $vendorId, null, json_encode(['note_text' => $noteText]));

            echo json_encode(['success' => true, 'message' => 'Internal note added successfully!']);
            exit();
        }

        // ── Delete Note ────────────────────────────────────────────────────────
        if ($action === 'delete') {
            $noteId = (int)($_POST['id'] ?? 0);
            if (!$noteId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Missing note ID.']);
                exit();
            }

            // Find vendor_id for logging
            $stmt = $conn->prepare("SELECT vendor_id, note_text FROM vendor_notes WHERE id = :id");
            $stmt->execute(['id' => $noteId]);
            $note = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$note) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Note not found.']);
                exit();
            }

            $vmsRepo->deleteNote($noteId);
            $vmsRepo->addTimelineEvent($note['vendor_id'], $sessionUserId, 'updated', 'Deleted internal note');
            $vmsRepo->logAudit($sessionUserId, 'delete_note', 'vendor_notes', $noteId, json_encode($note), null);

            echo json_encode(['success' => true, 'message' => 'Note deleted successfully!']);
            exit();
        }
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Action/Method not allowed.']);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
