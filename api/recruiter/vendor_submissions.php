<?php
/**
 * Rikso Recruiter API — Vendor Candidate Submissions
 * GET  /api/recruiter/vendor_submissions.php            — list submissions for recruiter's jobs
 * POST /api/recruiter/vendor_submissions.php action=accept    — set stage = Shortlisted
 * POST /api/recruiter/vendor_submissions.php action=reject    — set stage = Rejected
 * POST /api/recruiter/vendor_submissions.php action=move_ats  — push to job_applications
 * POST /api/recruiter/vendor_submissions.php action=add_notes — update recruiter_feedback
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
    // Resolve recruiter's job IDs
    $stmtJobIds = $conn->prepare("SELECT job_id FROM job_recruiters WHERE user_id = :uid");
    $stmtJobIds->execute(['uid' => $userId]);
    $jobIds = $stmtJobIds->fetchAll(PDO::FETCH_COLUMN);

    // ── GET: list submissions ──────────────────────────────────────────────
    if ($method === 'GET') {
        if (empty($jobIds)) {
            echo json_encode(['success' => true, 'data' => []]);
            exit();
        }

        $in = implode(',', array_fill(0, count($jobIds), '?'));
        $stmt = $conn->prepare("
            SELECT
                s.*,
                v.agency_name, v.contact_person, v.mobile AS vendor_mobile,
                j.job_title
            FROM vendor_submissions s
            JOIN vendors v ON v.id = s.vendor_id
            JOIN jobs j ON j.id = s.job_id
            WHERE s.job_id IN ({$in})
            ORDER BY s.id DESC
        ");
        $stmt->execute($jobIds);
        $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'data' => $submissions]);
        exit();
    }

    // ── POST: actions ─────────────────────────────────────────────────────
    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
        exit();
    }

    $action = trim($_POST['action'] ?? '');
    $subId  = (int)($_POST['id'] ?? 0);

    if (!$subId) {
        echo json_encode(['success' => false, 'message' => 'Submission ID required.']);
        exit();
    }

    // Verify this submission belongs to a recruiter's job
    $stmtOwn = $conn->prepare("SELECT * FROM vendor_submissions WHERE id = :id LIMIT 1");
    $stmtOwn->execute(['id' => $subId]);
    $sub = $stmtOwn->fetch(PDO::FETCH_ASSOC);

    if (!$sub || !in_array($sub['job_id'], $jobIds)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied to this submission.']);
        exit();
    }

    // accept: move to Shortlisted
    if ($action === 'accept') {
        $vms->updateSubmissionStage($subId, 'Shortlisted', '');

        // Notify vendor
        $stmtV = $conn->prepare("SELECT user_id, agency_name FROM vendors WHERE id = :id");
        $stmtV->execute(['id' => $sub['vendor_id']]);
        $vendor = $stmtV->fetch();
        if ($vendor) {
            $vms->createNotification(
                $vendor['user_id'],
                'Candidate Shortlisted',
                "Your candidate '{$sub['candidate_name']}' has been shortlisted for the job."
            );
        }
        echo json_encode(['success' => true, 'message' => 'Candidate shortlisted successfully.']);
        exit();
    }

    // reject
    if ($action === 'reject') {
        $reason = trim($_POST['reason'] ?? '');
        $vms->updateSubmissionStage($subId, 'Rejected', $reason);

        $stmtV = $conn->prepare("SELECT user_id, agency_name FROM vendors WHERE id = :id");
        $stmtV->execute(['id' => $sub['vendor_id']]);
        $vendor = $stmtV->fetch();
        if ($vendor) {
            $vms->createNotification(
                $vendor['user_id'],
                'Candidate Rejected',
                "Your candidate '{$sub['candidate_name']}' was not shortlisted. Reason: " . ($reason ?: 'Not specified') . "."
            );
        }
        echo json_encode(['success' => true, 'message' => 'Candidate rejected.']);
        exit();
    }

    // move_ats: push submission into job_applications pipeline
    if ($action === 'move_ats') {
        // Check if candidate_id exists, else we can't push to ATS
        $candidateId = $sub['candidate_id'] ?? null;
        if (!$candidateId) {
            echo json_encode(['success' => false, 'message' => 'No linked candidate profile. Cannot push to ATS without a candidate account.']);
            exit();
        }

        // Upsert into job_applications
        $stmtApp = $conn->prepare("
            INSERT INTO job_applications (job_id, candidate_id, resume_path, source, status)
            VALUES (:jid, :cid, :resume, 'Vendor', 'applied')
            ON DUPLICATE KEY UPDATE status = 'applied', source = 'Vendor', resume_path = :resume
        ");
        $stmtApp->execute([
            'jid'    => $sub['job_id'],
            'cid'    => $candidateId,
            'resume' => $sub['resume_path'],
        ]);

        $vms->updateSubmissionStage($subId, 'Shortlisted', 'Moved to ATS pipeline.');
        echo json_encode(['success' => true, 'message' => 'Candidate pushed to ATS pipeline.']);
        exit();
    }

    // add_notes: update recruiter feedback
    if ($action === 'add_notes') {
        $notes = trim($_POST['notes'] ?? '');
        $stmt  = $conn->prepare("UPDATE vendor_submissions SET recruiter_feedback = :feedback WHERE id = :id");
        $stmt->execute(['feedback' => $notes, 'id' => $subId]);
        echo json_encode(['success' => true, 'message' => 'Notes saved.']);
        exit();
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
