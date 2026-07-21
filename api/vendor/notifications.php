<?php
/**
 * Rikso — Vendor Notifications API
 * GET:  ?user_id=X  — returns all notifications for vendor user
 * POST: action=mark_read&id=X  — marks one as read
 * POST: action=mark_all_read&user_id=X — marks all as read
 */
require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database offline']);
    exit;
}

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
        if (!$userId) {
            echo json_encode(['success' => false, 'message' => 'user_id required']);
            exit;
        }
        $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 30");
        $stmt->execute(['uid' => $userId]);
        $notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $unread = array_filter($notifs, fn($n) => !$n['is_read']);
        echo json_encode(['success' => true, 'data' => $notifs, 'unread_count' => count($unread)]);
        exit;
    }

    if ($method === 'POST') {
        $action = trim($_POST['action'] ?? '');

        if ($action === 'mark_read') {
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) { echo json_encode(['success' => false, 'message' => 'id required']); exit; }
            $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id");
            $stmt->execute(['id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Marked as read']);
            exit;
        }

        if ($action === 'mark_all_read') {
            $userId = (int)($_POST['user_id'] ?? 0);
            if (!$userId) { echo json_encode(['success' => false, 'message' => 'user_id required']); exit; }
            $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid");
            $stmt->execute(['uid' => $userId]);
            echo json_encode(['success' => true, 'message' => 'All notifications marked as read']);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Unknown action']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
