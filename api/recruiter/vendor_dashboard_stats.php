<?php
/**
 * Rikso Recruiter API — Vendor Dashboard Stats
 * GET /api/recruiter/vendor_dashboard_stats.php
 * Returns KPI cards scoped to the logged-in recruiter's company.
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

try {
    // Resolve the recruiter's company (via recruiter_profiles → manager → company OR direct company mapping)
    // Primary: find company through jobs assigned to this recruiter
    $stmtCo = $conn->prepare("
        SELECT DISTINCT j.employer_id
        FROM jobs j
        JOIN job_recruiters jr ON jr.job_id = j.id
        WHERE jr.user_id = :uid
        LIMIT 1
    ");
    $stmtCo->execute(['uid' => $userId]);
    $employerId = $stmtCo->fetchColumn();

    // Get company_id from employer_id
    $companyId = null;
    if ($employerId) {
        $stmtCompany = $conn->prepare("SELECT id FROM companies WHERE user_id = :uid LIMIT 1");
        $stmtCompany->execute(['uid' => $employerId]);
        $companyId = $stmtCompany->fetchColumn() ?: null;
    }

    // Jobs assigned to this recruiter
    $stmtJobIds = $conn->prepare("
        SELECT jr.job_id FROM job_recruiters jr WHERE jr.user_id = :uid
    ");
    $stmtJobIds->execute(['uid' => $userId]);
    $jobIds = $stmtJobIds->fetchAll(PDO::FETCH_COLUMN);

    if (empty($jobIds)) {
        echo json_encode(['success' => true, 'data' => [
            'assigned_vendors'       => 0,
            'active_vendors'         => 0,
            'jobs_shared_vendors'    => 0,
            'candidates_submitted'   => 0,
            'interviews_from_vendors'=> 0,
            'offers_from_vendors'    => 0,
            'placements_through_vendors' => 0,
            'pending_responses'      => 0,
        ]]);
        exit();
    }

    $inPlaceholder = implode(',', array_fill(0, count($jobIds), '?'));

    // Assigned vendors (distinct) for these jobs
    $stmtAV = $conn->prepare("
        SELECT COUNT(DISTINCT vendor_id) FROM vendor_job_assignments
        WHERE job_id IN ({$inPlaceholder})
    ");
    $stmtAV->execute($jobIds);
    $assignedVendors = (int)$stmtAV->fetchColumn();

    // Active vendors (status=Approved) among assigned
    $stmtActV = $conn->prepare("
        SELECT COUNT(DISTINCT ja.vendor_id) FROM vendor_job_assignments ja
        JOIN vendors v ON v.id = ja.vendor_id
        WHERE ja.job_id IN ({$inPlaceholder}) AND v.status = 'Approved'
    ");
    $stmtActV->execute($jobIds);
    $activeVendors = (int)$stmtActV->fetchColumn();

    // Jobs shared with vendors
    $stmtJSV = $conn->prepare("
        SELECT COUNT(DISTINCT job_id) FROM vendor_job_assignments
        WHERE job_id IN ({$inPlaceholder})
    ");
    $stmtJSV->execute($jobIds);
    $jobsShared = (int)$stmtJSV->fetchColumn();

    // Candidates submitted for these jobs
    $stmtCS = $conn->prepare("
        SELECT COUNT(*) FROM vendor_submissions
        WHERE job_id IN ({$inPlaceholder})
    ");
    $stmtCS->execute($jobIds);
    $candidatesSubmitted = (int)$stmtCS->fetchColumn();

    // Interviews from vendor submissions
    $stmtIFV = $conn->prepare("
        SELECT COUNT(*) FROM vendor_submissions
        WHERE job_id IN ({$inPlaceholder}) AND current_stage = 'Interview Scheduled'
    ");
    $stmtIFV->execute($jobIds);
    $interviewsFromVendors = (int)$stmtIFV->fetchColumn();

    // Offers from vendor candidates
    $stmtOFV = $conn->prepare("
        SELECT COUNT(*) FROM vendor_submissions
        WHERE job_id IN ({$inPlaceholder}) AND current_stage = 'Offered'
    ");
    $stmtOFV->execute($jobIds);
    $offersFromVendors = (int)$stmtOFV->fetchColumn();

    // Placements through vendors
    $stmtPTV = $conn->prepare("
        SELECT COUNT(*) FROM vendor_submissions
        WHERE job_id IN ({$inPlaceholder}) AND current_stage = 'Joined'
    ");
    $stmtPTV->execute($jobIds);
    $placementsVendors = (int)$stmtPTV->fetchColumn();

    // Pending vendor responses (assignments with status='Open' and no submissions yet)
    $stmtPR = $conn->prepare("
        SELECT COUNT(*) FROM vendor_job_assignments ja
        WHERE ja.job_id IN ({$inPlaceholder})
          AND ja.status = 'Open'
          AND (SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = ja.vendor_id AND s.job_id = ja.job_id) = 0
    ");
    $stmtPR->execute($jobIds);
    $pendingResponses = (int)$stmtPR->fetchColumn();

    echo json_encode(['success' => true, 'data' => [
        'assigned_vendors'           => $assignedVendors,
        'active_vendors'             => $activeVendors,
        'jobs_shared_vendors'        => $jobsShared,
        'candidates_submitted'       => $candidatesSubmitted,
        'interviews_from_vendors'    => $interviewsFromVendors,
        'offers_from_vendors'        => $offersFromVendors,
        'placements_through_vendors' => $placementsVendors,
        'pending_responses'          => $pendingResponses,
    ]]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
