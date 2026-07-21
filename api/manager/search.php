<?php
/**
 * Rikso — Manager Global Search API
 * GET /api/manager/search.php?q=query&type=recruiters|jobs|candidates|applications
 */

require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!$conn) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'DB offline']); exit(); }

$q    = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'all';

if (strlen($q) < 2) {
    echo json_encode(['success' => true, 'data' => []]);
    exit();
}

$results = [];

try {
    if ($type === 'all' || $type === 'recruiters') {
        $stmt = $conn->prepare("SELECT id, full_name AS name, email, 'recruiter' AS type FROM users WHERE role='recruiter' AND (full_name LIKE :q OR email LIKE :q2) LIMIT 5");
        $stmt->execute([':q'=>"%$q%",':q2'=>"%$q%"]);
        $results['recruiters'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($type === 'all' || $type === 'jobs') {
        $stmt = $conn->prepare("SELECT id, job_title AS name, company_name, status, 'job' AS type FROM jobs WHERE job_title LIKE :q OR company_name LIKE :q2 LIMIT 5");
        $stmt->execute([':q'=>"%$q%",':q2'=>"%$q%"]);
        $results['jobs'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($type === 'all' || $type === 'candidates') {
        $stmt = $conn->prepare("SELECT u.id, u.full_name AS name, u.email, 'candidate' AS type FROM users u WHERE u.role='candidate' AND (u.full_name LIKE :q OR u.email LIKE :q2) LIMIT 5");
        $stmt->execute([':q'=>"%$q%",':q2'=>"%$q%"]);
        $results['candidates'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($type === 'all' || $type === 'applications') {
        $stmt = $conn->prepare("SELECT ja.id, u.full_name AS candidate, j.job_title, ja.status, 'application' AS type FROM job_applications ja JOIN candidates c ON ja.candidate_id = c.id JOIN users u ON c.user_id = u.id JOIN jobs j ON ja.job_id = j.id WHERE u.full_name LIKE :q OR j.job_title LIKE :q2 LIMIT 5");
        $stmt->execute([':q'=>"%$q%",':q2'=>"%$q%"]);
        $results['applications'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(['success' => true, 'data' => $results]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
