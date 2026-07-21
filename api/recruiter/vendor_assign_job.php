<?php
/**
 * Rikso Recruiter API — Vendor Job Assignments
 * GET  /api/recruiter/vendor_assign_job.php              — list assignments for recruiter's jobs
 * POST /api/recruiter/vendor_assign_job.php action=assign      — assign vendor to job
 * POST /api/recruiter/vendor_assign_job.php action=update_status — change status / extend deadline
 * POST /api/recruiter/vendor_assign_job.php action=remove       — remove vendor assignment
 * POST /api/recruiter/vendor_assign_job.php action=get_jobs     — get recruiter's open jobs (for modal)
 * POST /api/recruiter/vendor_assign_job.php action=get_vendors  — get available vendors (for modal)
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/VmsRepository.php';
header('Content-Type: application/json; charset=utf-8');

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$vms    = new VmsRepository($conn);

try {
    // ── GET: List all assignments for recruiter's jobs ─────────────────────
    if ($method === 'GET') {
        $stmtJobIds = $conn->prepare("SELECT job_id FROM job_recruiters WHERE user_id = :uid");
        $stmtJobIds->execute(['uid' => $userId]);
        $jobIds = $stmtJobIds->fetchAll(PDO::FETCH_COLUMN);

        if (empty($jobIds)) {
            echo json_encode(['success' => true, 'data' => []]);
            exit();
        }

        $in = implode(',', array_fill(0, count($jobIds), '?'));
        $stmt = $conn->prepare("
            SELECT
                ja.*,
                v.agency_name, v.contact_person, v.mobile, v.status AS vendor_status,
                j.job_title,
                u.full_name AS assigned_by_name,
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = ja.vendor_id AND s.job_id = ja.job_id), 0) AS submissions_count
            FROM vendor_job_assignments ja
            JOIN vendors v ON v.id = ja.vendor_id
            JOIN jobs j ON j.id = ja.job_id
            LEFT JOIN users u ON u.id = ja.assigned_by
            WHERE ja.job_id IN ({$in})
            ORDER BY ja.assigned_at DESC
        ");
        $stmt->execute($jobIds);
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'data' => $assignments]);
        exit();
    }

    // ── POST ──────────────────────────────────────────────────────────────
    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
        exit();
    }

    $action = trim($_POST['action'] ?? '');

    // get_jobs: return recruiter's active jobs for assign modal
    if ($action === 'get_jobs') {
        $stmt = $conn->prepare("
            SELECT j.id, j.job_title, j.status, j.company_name
            FROM jobs j
            JOIN job_recruiters jr ON jr.job_id = j.id
            WHERE jr.user_id = :uid AND j.status = 'active'
            ORDER BY j.job_title ASC
        ");
        $stmt->execute(['uid' => $userId]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit();
    }

    // get_vendors: return available vendors mapped to recruiter's company
    if ($action === 'get_vendors') {
        // Resolve company
        $stmtEmp = $conn->prepare("
            SELECT DISTINCT j.employer_id FROM jobs j JOIN job_recruiters jr ON jr.job_id = j.id
            WHERE jr.user_id = :uid LIMIT 1
        ");
        $stmtEmp->execute(['uid' => $userId]);
        $employerId = $stmtEmp->fetchColumn();

        $companyId = null;
        if ($employerId) {
            $stmtCo = $conn->prepare("SELECT id FROM companies WHERE user_id = :uid LIMIT 1");
            $stmtCo->execute(['uid' => $employerId]);
            $companyId = $stmtCo->fetchColumn() ?: null;
        }

        if ($companyId) {
            $stmt = $conn->prepare("
                SELECT v.id, v.agency_name, v.contact_person, u.email, v.status
                FROM vendors v
                JOIN users u ON u.id = v.user_id
                JOIN vendor_client_mapping m ON m.vendor_id = v.id
                WHERE v.deleted_at IS NULL AND v.status = 'Approved'
                  AND m.company_id = :cid AND m.status = 'active'
                ORDER BY v.agency_name ASC
            ");
            $stmt->execute(['cid' => $companyId]);
        } else {
            $stmt = $conn->prepare("
                SELECT v.id, v.agency_name, v.contact_person, u.email, v.status
                FROM vendors v JOIN users u ON u.id = v.user_id
                WHERE v.deleted_at IS NULL AND v.status = 'Approved'
                ORDER BY v.agency_name ASC
            ");
            $stmt->execute();
        }
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit();
    }

    // assign: assign a vendor to a job
    if ($action === 'assign') {
        $vendorId    = (int)($_POST['vendor_id']    ?? 0);
        $jobId       = (int)($_POST['job_id']       ?? 0);
        $deadline    = trim($_POST['deadline']       ?? '');
        $candLimit   = max(1, (int)($_POST['candidate_limit'] ?? 10));
        $notes       = trim($_POST['notes']          ?? '');
        $priority    = trim($_POST['priority']       ?? 'Medium');

        if (!$vendorId || !$jobId) {
            echo json_encode(['success' => false, 'message' => 'Vendor ID and Job ID are required.']);
            exit();
        }

        // Ensure job belongs to this recruiter
        $stmtChk = $conn->prepare("SELECT id FROM job_recruiters WHERE job_id = :jid AND user_id = :uid LIMIT 1");
        $stmtChk->execute(['jid' => $jobId, 'uid' => $userId]);
        if (!$stmtChk->fetchColumn()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'You can only assign vendors to your own jobs.']);
            exit();
        }

        $stmt = $conn->prepare("
            INSERT INTO vendor_job_assignments (vendor_id, job_id, priority, status, assigned_by, deadline, candidate_limit, assignment_notes)
            VALUES (:vid, :jid, :priority, 'Open', :assigned_by, :deadline, :limit, :notes)
            ON DUPLICATE KEY UPDATE
                priority = :priority, status = 'Open',
                assigned_by = :assigned_by, deadline = :deadline,
                candidate_limit = :limit, assignment_notes = :notes
        ");
        $stmt->execute([
            'vid'         => $vendorId,
            'jid'         => $jobId,
            'priority'    => $priority,
            'assigned_by' => $userId,
            'deadline'    => $deadline ?: null,
            'limit'       => $candLimit,
            'notes'       => $notes ?: null,
        ]);

        // Notify vendor
        $stmtV = $conn->prepare("SELECT agency_name, user_id FROM vendors WHERE id = :id");
        $stmtV->execute(['id' => $vendorId]);
        $vendorRow = $stmtV->fetch();

        $stmtJ = $conn->prepare("SELECT job_title FROM jobs WHERE id = :id");
        $stmtJ->execute(['id' => $jobId]);
        $jobTitle = $stmtJ->fetchColumn();

        if ($vendorRow && $jobTitle) {
            $vms->createNotification(
                $vendorRow['user_id'],
                'New Job Assignment',
                "You have been assigned a new job: '{$jobTitle}'. Please submit candidates by " . ($deadline ?: 'no deadline') . "."
            );
        }

        // Notify recruiter
        $vms->createNotification(
            $userId,
            'Vendor Assigned',
            "Vendor '{$vendorRow['agency_name']}' successfully assigned to job '{$jobTitle}'."
        );

        echo json_encode(['success' => true, 'message' => 'Vendor assigned to job successfully.']);
        exit();
    }

    // update_status: change assignment status or extend deadline
    if ($action === 'update_status') {
        $assignmentId = (int)($_POST['id']       ?? 0);
        $status       = trim($_POST['status']     ?? '');
        $deadline     = trim($_POST['deadline']   ?? '');

        if (!$assignmentId) {
            echo json_encode(['success' => false, 'message' => 'Assignment ID required.']);
            exit();
        }

        $sets = [];
        $params = ['id' => $assignmentId];
        if ($status !== '') { $sets[] = 'status = :status'; $params['status'] = $status; }
        if ($deadline !== '') { $sets[] = 'deadline = :deadline'; $params['deadline'] = $deadline; }

        if (!empty($sets)) {
            $stmt = $conn->prepare("UPDATE vendor_job_assignments SET " . implode(', ', $sets) . " WHERE id = :id");
            $stmt->execute($params);
        }

        echo json_encode(['success' => true, 'message' => 'Assignment updated successfully.']);
        exit();
    }

    // remove: delete the assignment
    if ($action === 'remove') {
        $assignmentId = (int)($_POST['id'] ?? 0);
        if (!$assignmentId) {
            echo json_encode(['success' => false, 'message' => 'Assignment ID required.']);
            exit();
        }
        $stmt = $conn->prepare("DELETE FROM vendor_job_assignments WHERE id = :id");
        $stmt->execute(['id' => $assignmentId]);
        echo json_encode(['success' => true, 'message' => 'Vendor assignment removed.']);
        exit();
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
