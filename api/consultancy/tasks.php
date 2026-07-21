<?php
/**
 * Rikso REST API — Consultancy Task Management
 * POST/GET/DELETE /api/consultancy/tasks.php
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
        $stmt = $conn->prepare("SELECT t.*, u.full_name AS assignee_name FROM recruiter_tasks t JOIN users u ON t.assigned_to = u.id WHERE t.consultancy_id = :cid ORDER BY t.id DESC");
        $stmt->execute(['cid' => $consultancyId]);
        $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $tasks]);
        exit();
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $assignedTo = (int)($_POST['assigned_to'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $priority = trim($_POST['priority'] ?? 'Medium');
            $dueDate = trim($_POST['due_date'] ?? '');

            if (empty($title) || !$assignedTo || empty($dueDate)) {
                echo json_encode(['success' => false, 'message' => 'Title, Assignee, and Due Date are required.']);
                exit();
            }

            $stmt = $conn->prepare("INSERT INTO recruiter_tasks (consultancy_id, assigned_to, title, description, priority, due_date) VALUES (:cid, :assignee, :title, :description, :priority, :due_date)");
            $stmt->execute([
                'cid' => $consultancyId,
                'assignee' => $assignedTo,
                'title' => $title,
                'description' => $description,
                'priority' => $priority,
                'due_date' => $dueDate
            ]);

            echo json_encode(['success' => true, 'message' => 'Task created successfully.']);
            exit();
        }

        if ($action === 'update_status') {
            $taskId = (int)($_POST['task_id'] ?? 0);
            $status = trim($_POST['status'] ?? '');

            if (!$taskId || !$status) {
                echo json_encode(['success' => false, 'message' => 'Task ID and status are required.']);
                exit();
            }

            $stmt = $conn->prepare("UPDATE recruiter_tasks SET status = :status WHERE id = :id AND consultancy_id = :cid");
            $stmt->execute(['status' => $status, 'id' => $taskId, 'cid' => $consultancyId]);

            echo json_encode(['success' => true, 'message' => 'Task status updated.']);
            exit();
        }
    }

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
