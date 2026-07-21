<?php
/**
 * Rikso Recruiter API — Vendor Messages
 * GET  /api/recruiter/vendor_messages.php?vendor_id=N  — fetch message thread
 * POST /api/recruiter/vendor_messages.php action=send  — send a message
 * POST /api/recruiter/vendor_messages.php action=mark_read — mark messages as read
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    // ── GET: fetch thread ──────────────────────────────────────────────────
    if ($method === 'GET') {
        $vendorId = (int)($_GET['vendor_id'] ?? 0);
        if (!$vendorId) {
            echo json_encode(['success' => false, 'message' => 'vendor_id required.']);
            exit();
        }

        $stmt = $conn->prepare("
            SELECT m.*, s.full_name AS sender_name, r.full_name AS recipient_name
            FROM vendor_messages m
            JOIN users s ON s.id = m.sender_id
            JOIN users r ON r.id = m.recipient_id
            WHERE m.vendor_id = :vid
              AND (m.sender_id = :uid OR m.recipient_id = :uid)
            ORDER BY m.created_at ASC
        ");
        $stmt->execute(['vid' => $vendorId, 'uid' => $userId]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Mark incoming as read
        $stmtMark = $conn->prepare("
            UPDATE vendor_messages SET is_read = 1
            WHERE vendor_id = :vid AND recipient_id = :uid AND is_read = 0
        ");
        $stmtMark->execute(['vid' => $vendorId, 'uid' => $userId]);

        echo json_encode(['success' => true, 'data' => $messages]);
        exit();
    }

    // ── POST ──────────────────────────────────────────────────────────────
    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
        exit();
    }

    $action = trim($_POST['action'] ?? '');

    if ($action === 'send') {
        $vendorId    = (int)($_POST['vendor_id']     ?? 0);
        $messageText = trim($_POST['message']        ?? '');
        $msgType     = trim($_POST['message_type']   ?? 'general');

        if (!$vendorId || !$messageText) {
            echo json_encode(['success' => false, 'message' => 'vendor_id and message are required.']);
            exit();
        }

        $allowedTypes = ['general', 'job_update', 'feedback', 'interview_details', 'rejection'];
        if (!in_array($msgType, $allowedTypes)) $msgType = 'general';

        // Get vendor's user_id to set as recipient
        $stmtV = $conn->prepare("SELECT user_id FROM vendors WHERE id = :id AND deleted_at IS NULL LIMIT 1");
        $stmtV->execute(['id' => $vendorId]);
        $vendorUserId = $stmtV->fetchColumn();

        if (!$vendorUserId) {
            echo json_encode(['success' => false, 'message' => 'Vendor not found.']);
            exit();
        }

        $stmt = $conn->prepare("
            INSERT INTO vendor_messages (vendor_id, sender_id, recipient_id, message, message_type)
            VALUES (:vid, :sender, :recipient, :msg, :type)
        ");
        $stmt->execute([
            'vid'       => $vendorId,
            'sender'    => $userId,
            'recipient' => $vendorUserId,
            'msg'       => $messageText,
            'type'      => $msgType,
        ]);

        // Create in-app notification for vendor
        $stmtNotif = $conn->prepare("
            INSERT INTO notifications (user_id, title, message) VALUES (:uid, :title, :msg)
        ");
        $stmtNotif->execute([
            'uid'   => $vendorUserId,
            'title' => 'New Message from Recruiter',
            'msg'   => mb_substr($messageText, 0, 120),
        ]);

        echo json_encode(['success' => true, 'message' => 'Message sent.']);
        exit();
    }

    if ($action === 'mark_read') {
        $vendorId = (int)($_POST['vendor_id'] ?? 0);
        if ($vendorId) {
            $stmt = $conn->prepare("
                UPDATE vendor_messages SET is_read = 1
                WHERE vendor_id = :vid AND recipient_id = :uid
            ");
            $stmt->execute(['vid' => $vendorId, 'uid' => $userId]);
        }
        echo json_encode(['success' => true]);
        exit();
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
