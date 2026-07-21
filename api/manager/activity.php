<?php
/**
 * Rikso — Manager Activity Feed API
 * GET /api/manager/activity.php
 * Returns live activity log from audit_logs + recent jobs/interviews/offers.
 */

require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!$conn) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'DB offline']); exit(); }

try {
    $activities = [];

    // Recent job applications (last 10)
    $apps = $conn->query("
        SELECT ja.id, u.full_name AS candidate, j.job_title, ja.created_at,
               'application' AS type, 'Candidate Applied' AS event
        FROM job_applications ja
        JOIN candidates c ON ja.candidate_id = c.id
        JOIN users u ON c.user_id = u.id
        JOIN jobs j ON ja.job_id = j.id
        ORDER BY ja.created_at DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Recent interviews scheduled (last 5)
    $interviews = $conn->query("
        SELECT i.id, u.full_name AS candidate, j.job_title, i.interview_date AS created_at,
               'interview' AS type,
               CONCAT('Interview ', i.status) AS event
        FROM interviews i
        JOIN job_applications ja ON i.application_id = ja.id
        JOIN candidates c ON ja.candidate_id = c.id
        JOIN users u ON c.user_id = u.id
        JOIN jobs j ON ja.job_id = j.id
        ORDER BY i.created_at DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Recent offers
    $offers = $conn->query("
        SELECT o.id, u.full_name AS candidate, j.job_title, o.created_at,
               'offer' AS type,
               CONCAT('Offer ', o.status) AS event
        FROM offers o
        JOIN job_applications ja ON o.application_id = ja.id
        JOIN candidates c ON ja.candidate_id = c.id
        JOIN users u ON c.user_id = u.id
        JOIN jobs j ON ja.job_id = j.id
        ORDER BY o.created_at DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Recent job postings
    $jobs = $conn->query("
        SELECT j.id, j.job_title, j.company_name, j.created_at,
               'job' AS type, 'Job Posted' AS event, NULL AS candidate
        FROM jobs j
        ORDER BY j.created_at DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Merge and sort by created_at desc
    $activities = array_merge($apps, $interviews, $offers, $jobs);
    usort($activities, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));
    $activities = array_slice($activities, 0, 20);

    echo json_encode(['success' => true, 'data' => $activities]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
