<?php
/**
 * Rikso REST API — Vendor Recruiter Assignments
 * GET /api/vendor/recruiter_assignments.php          - Get all assignments for logged-in vendor
 * GET /api/vendor/recruiter_assignments.php?id=X      - Get details of a specific assignment
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

$userId = $_SESSION['user_id'] ?? null;
$vendorId = $_SESSION['vendor_id'] ?? null;
$role = $_SESSION['role'] ?? null;

if (!$userId || !$vendorId || $role !== 'vendor') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Only logged-in vendors can access this.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
    exit();
}

try {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

    if ($id) {
        // Fetch specific assignment details
        $stmt = $conn->prepare("
            SELECT 
                ja.id AS assignment_id,
                ja.priority,
                ja.status AS assignment_status,
                ja.assigned_at,
                ja.deadline,
                ja.candidate_limit,
                ja.assignment_notes,
                
                -- Recruiter details
                rec.id AS recruiter_user_id,
                rec.full_name AS recruiter_name,
                rec.email AS recruiter_email,
                rp.phone AS recruiter_phone,
                rp.specialization AS recruiter_specialization,
                
                -- Job details
                j.id AS job_id,
                j.job_title,
                j.skills AS job_skills,
                j.min_experience,
                j.max_experience,
                j.job_locations,
                COALESCE(j.department, '') AS job_department,
                COALESCE(c.company_name, j.company_name, '') AS company_name,
                j.min_salary,
                j.max_salary,
                
                -- Submission stats
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = ja.vendor_id AND s.job_id = ja.job_id), 0) AS submissions_count
                
            FROM vendor_job_assignments ja
            JOIN jobs j ON ja.job_id = j.id
            LEFT JOIN companies c ON ja.company_id = c.id
            LEFT JOIN users rec ON ja.assigned_by = rec.id
            LEFT JOIN recruiter_profiles rp ON rec.id = rp.user_id
            WHERE ja.id = :id AND ja.vendor_id = :vid
            LIMIT 1
        ");
        $stmt->execute(['id' => $id, 'vid' => $vendorId]);
        $assignment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$assignment) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Assignment not found or access denied.']);
            exit();
        }

        echo json_encode(['success' => true, 'data' => $assignment]);
        exit();
    } else {
        // Fetch all assignments for this vendor
        $stmt = $conn->prepare("
            SELECT 
                ja.id AS assignment_id,
                ja.priority,
                ja.status AS assignment_status,
                ja.assigned_at,
                ja.deadline,
                ja.candidate_limit,
                ja.assignment_notes,
                
                -- Recruiter details
                rec.full_name AS recruiter_name,
                rec.email AS recruiter_email,
                rp.phone AS recruiter_phone,
                
                -- Job details
                j.id AS job_id,
                j.job_title,
                COALESCE(j.department, '') AS job_department,
                COALESCE(c.company_name, j.company_name, '') AS company_name,
                
                -- Submission stats
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = ja.vendor_id AND s.job_id = ja.job_id), 0) AS submissions_count
                
            FROM vendor_job_assignments ja
            JOIN jobs j ON ja.job_id = j.id
            LEFT JOIN companies c ON ja.company_id = c.id
            LEFT JOIN users rec ON ja.assigned_by = rec.id
            LEFT JOIN recruiter_profiles rp ON rec.id = rp.user_id
            WHERE ja.vendor_id = :vid
            ORDER BY ja.assigned_at DESC
        ");
        $stmt->execute(['vid' => $vendorId]);
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'data' => $assignments]);
        exit();
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    exit();
}
