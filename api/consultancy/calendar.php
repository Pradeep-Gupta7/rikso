<?php
/**
 * Rikso REST API — Consultancy Calendar Events
 * GET /api/consultancy/calendar.php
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

try {
    // Fetch consultancy owner's user_id
    $stmtUser = $conn->prepare("SELECT user_id FROM consultancies WHERE id = :cid LIMIT 1");
    $stmtUser->execute(['cid' => $consultancyId]);
    $ownerUserId = (int)$stmtUser->fetchColumn();

    $events = [];

    // 1. Fetch Interviews
    $stmtInt = $conn->prepare("
        SELECT i.id, i.interview_date AS event_date, i.type, i.status, 
               u.full_name AS candidate_name, j.job_title 
        FROM interviews i 
        JOIN job_applications ja ON i.application_id = ja.id 
        JOIN jobs j ON ja.job_id = j.id 
        JOIN candidates c ON ja.candidate_id = c.id 
        JOIN users u ON c.user_id = u.id 
        WHERE j.employer_id = :owner
        ORDER BY i.interview_date ASC
    ");
    $stmtInt->execute(['owner' => $ownerUserId]);
    $interviews = $stmtInt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($interviews as $row) {
        $events[] = [
            'id' => 'int_' . $row['id'],
            'title' => 'Interview: ' . $row['candidate_name'] . ' (' . $row['job_title'] . ')',
            'date' => date('Y-m-d', strtotime($row['event_date'])),
            'time' => date('H:i', strtotime($row['event_date'])),
            'type' => 'interview',
            'badge_class' => 'bg-primary',
            'description' => 'Format: ' . ucfirst($row['type']) . ' | Status: ' . ucfirst($row['status'])
        ];
    }

    // 2. Fetch CRM Lead Follow-ups
    $stmtFol = $conn->prepare("
        SELECT f.id, f.scheduled_at AS event_date, f.type, f.notes, l.company_name, l.contact_name
        FROM crm_followups f 
        JOIN crm_leads l ON f.lead_id = l.id 
        WHERE l.consultancy_id = :cid
        ORDER BY f.scheduled_at ASC
    ");
    $stmtFol->execute(['cid' => $consultancyId]);
    $followups = $stmtFol->fetchAll(PDO::FETCH_ASSOC);
    foreach ($followups as $row) {
        $events[] = [
            'id' => 'fol_' . $row['id'],
            'title' => 'CRM Followup: ' . $row['type'] . ' with ' . $row['company_name'] . ' (' . $row['contact_name'] . ')',
            'date' => date('Y-m-d', strtotime($row['event_date'])),
            'time' => date('H:i', strtotime($row['event_date'])),
            'type' => 'meeting',
            'badge_class' => 'bg-success',
            'description' => $row['notes'] ?: 'No notes'
        ];
    }

    // 3. Fetch Placements Joining Dates
    $stmtPlc = $conn->prepare("
        SELECT p.id, p.joining_date AS event_date, u.full_name AS candidate_name, j.job_title, j.company_name 
        FROM placements p 
        JOIN job_applications ja ON p.application_id = ja.id 
        JOIN jobs j ON ja.job_id = j.id 
        JOIN candidates c ON ja.candidate_id = c.id 
        JOIN users u ON c.user_id = u.id 
        WHERE j.employer_id = :owner
        ORDER BY p.joining_date ASC
    ");
    $stmtPlc->execute(['owner' => $ownerUserId]);
    $placements = $stmtPlc->fetchAll(PDO::FETCH_ASSOC);
    foreach ($placements as $row) {
        $events[] = [
            'id' => 'plc_' . $row['id'],
            'title' => 'Joining: ' . $row['candidate_name'] . ' at ' . $row['company_name'],
            'date' => $row['event_date'],
            'time' => '09:00',
            'type' => 'joining',
            'badge_class' => 'bg-warning text-dark',
            'description' => 'Role: ' . $row['job_title']
        ];
    }

    // 4. Fetch Recruiter Tasks
    $stmtTsk = $conn->prepare("
        SELECT t.id, t.due_date AS event_date, t.title, t.priority, u.full_name AS assignee_name
        FROM recruiter_tasks t
        JOIN users u ON t.assigned_to = u.id
        WHERE t.consultancy_id = :cid
        ORDER BY t.due_date ASC
    ");
    $stmtTsk->execute(['cid' => $consultancyId]);
    $tasks = $stmtTsk->fetchAll(PDO::FETCH_ASSOC);
    foreach ($tasks as $row) {
        $events[] = [
            'id' => 'tsk_' . $row['id'],
            'title' => 'Task Due: ' . $row['title'] . ' (Assigned to: ' . $row['assignee_name'] . ')',
            'date' => $row['event_date'],
            'time' => '18:00',
            'type' => 'task',
            'badge_class' => 'bg-info text-white',
            'description' => 'Priority: ' . $row['priority']
        ];
    }

    // 5. Fetch Invoice Due Dates
    $stmtInv = $conn->prepare("
        SELECT id, due_date AS event_date, invoice_number, total_amount, status 
        FROM invoices 
        WHERE consultancy_id = :cid
        ORDER BY due_date ASC
    ");
    $stmtInv->execute(['cid' => $consultancyId]);
    $invoices = $stmtInv->fetchAll(PDO::FETCH_ASSOC);
    foreach ($invoices as $row) {
        $events[] = [
            'id' => 'inv_' . $row['id'],
            'title' => 'Invoice Due: ' . $row['invoice_number'] . ' ($' . number_format($row['total_amount'], 2) . ')',
            'date' => $row['event_date'],
            'time' => '17:00',
            'type' => 'invoice',
            'badge_class' => 'bg-danger',
            'description' => 'Status: ' . ucfirst($row['status'])
        ];
    }

    // 6. Fetch Subscription Expiry / Renewal Dates
    $stmtSub = $conn->prepare("
        SELECT s.id, s.end_date AS event_date, sp.name AS plan_name 
        FROM subscriptions s 
        LEFT JOIN subscription_plans sp ON s.plan_id = sp.id 
        WHERE s.consultancy_id = :cid AND s.status = 'active'
        ORDER BY s.end_date ASC
    ");
    $stmtSub->execute(['cid' => $consultancyId]);
    $subs = $stmtSub->fetchAll(PDO::FETCH_ASSOC);
    foreach ($subs as $row) {
        if ($row['event_date']) {
            $events[] = [
                'id' => 'sub_' . $row['id'],
                'title' => 'Subscription Renewal (' . $row['plan_name'] . ')',
                'date' => date('Y-m-d', strtotime($row['event_date'])),
                'time' => '00:00',
                'type' => 'renewal',
                'badge_class' => 'bg-secondary',
                'description' => 'Plan expires or renews on this day.'
            ];
        }
    }

    echo json_encode(['success' => true, 'data' => $events]);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'API Error: ' . $e->getMessage()]);
}
