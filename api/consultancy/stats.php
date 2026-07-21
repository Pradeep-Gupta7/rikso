<?php
/**
 * Rikso REST API — Consultancy Dashboard Stats
 * GET /api/consultancy/stats.php
 */
require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$consultancyId = $_SESSION['consultancy_id'] ?? $_GET['consultancy_id'] ?? null;

if (!$consultancyId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Consultancy ID is required.']);
    exit();
}

try {
    // 1. Fetch KPI Cards
    // Total recruiters in team
    $stmt1 = $conn->prepare("SELECT COUNT(*) FROM consultancy_team WHERE consultancy_id = :cid");
    $stmt1->execute(['cid' => $consultancyId]);
    $totalRecruiters = (int) $stmt1->fetchColumn();

    // Active recruiters (mock/active sessions/status)
    $activeRecruiters = $totalRecruiters; 

    // Team Leads count
    $stmt2 = $conn->prepare("SELECT COUNT(*) FROM consultancy_team WHERE consultancy_id = :cid AND role = 'Team Lead'");
    $stmt2->execute(['cid' => $consultancyId]);
    $teamLeaders = (int) $stmt2->fetchColumn();

    // Total Clients
    $stmt3 = $conn->prepare("SELECT COUNT(*) FROM consultancy_clients WHERE consultancy_id = :cid");
    $stmt3->execute(['cid' => $consultancyId]);
    $totalClients = (int) $stmt3->fetchColumn();

    $stmt3_1 = $conn->prepare("SELECT COUNT(*) FROM consultancy_clients WHERE consultancy_id = :cid AND contract_status = 'Active'");
    $stmt3_1->execute(['cid' => $consultancyId]);
    $activeClients = (int) $stmt3_1->fetchColumn();

    // Consultancy owner's user_id
    $stmtUser = $conn->prepare("SELECT user_id, credits, resume_credits, job_credits, unlock_credits FROM consultancies WHERE id = :cid");
    $stmtUser->execute(['cid' => $consultancyId]);
    $consObj = $stmtUser->fetch(PDO::FETCH_ASSOC);
    $ownerUserId = $consObj ? (int)$consObj['user_id'] : 0;

    // Jobs metrics
    $stmtJobs = $conn->prepare("SELECT COUNT(CASE WHEN status='active' THEN 1 END) as active, COUNT(CASE WHEN status='draft' THEN 1 END) as draft, COUNT(CASE WHEN status='closed' THEN 1 END) as closed FROM jobs WHERE employer_id = :owner");
    $stmtJobs->execute(['owner' => $ownerUserId]);
    $jobCounts = $stmtJobs->fetch(PDO::FETCH_ASSOC);
    $activeJobs = (int)($jobCounts['active'] ?? 0);
    $draftJobs = (int)($jobCounts['draft'] ?? 0);
    $closedJobs = (int)($jobCounts['closed'] ?? 0);

    // Applications & Funnel details
    $stmtApps = $conn->prepare("SELECT COUNT(*) FROM job_applications ja JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = :owner");
    $stmtApps->execute(['owner' => $ownerUserId]);
    $totalApplications = (int) $stmtApps->fetchColumn();

    // Interviews
    $stmtInterviews = $conn->prepare("SELECT COUNT(*) FROM interviews i JOIN job_applications ja ON i.application_id = ja.id JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = :owner");
    $stmtInterviews->execute(['owner' => $ownerUserId]);
    $interviews = (int) $stmtInterviews->fetchColumn();

    // Offers
    $stmtOffers = $conn->prepare("SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = :owner");
    $stmtOffers->execute(['owner' => $ownerUserId]);
    $offers = (int) $stmtOffers->fetchColumn();

    // Placements (Hired/Joined)
    $stmtPlacements = $conn->prepare("SELECT COUNT(*) FROM placements p JOIN job_applications ja ON p.application_id = ja.id JOIN jobs j ON ja.job_id = j.id WHERE j.employer_id = :owner");
    $stmtPlacements->execute(['owner' => $ownerUserId]);
    $placements = (int) $stmtPlacements->fetchColumn();

    // Finance Metrics
    $stmtPaid = $conn->prepare("SELECT COALESCE(SUM(total_amount), 0.00) FROM invoices WHERE consultancy_id = :cid AND status = 'paid'");
    $stmtPaid->execute(['cid' => $consultancyId]);
    $monthlyRevenue = (float) $stmtPaid->fetchColumn();

    $stmtPending = $conn->prepare("SELECT COALESCE(SUM(total_amount), 0.00) FROM invoices WHERE consultancy_id = :cid AND status = 'unpaid'");
    $stmtPending->execute(['cid' => $consultancyId]);
    $pendingPayments = (float) $stmtPending->fetchColumn();

    // Active Subscriptions & Credits
    $stmtSub = $conn->prepare("SELECT COUNT(*) FROM subscriptions WHERE consultancy_id = :cid AND status = 'active'");
    $stmtSub->execute(['cid' => $consultancyId]);
    $activeSubs = (int) $stmtSub->fetchColumn();

    $remainingCredits = $consObj ? (int)$consObj['credits'] : 0;
    $remainingResumeCredits = $consObj ? (int)$consObj['resume_credits'] : 0;
    $remainingJobCredits = $consObj ? (int)$consObj['job_credits'] : 0;

    echo json_encode([
        'success' => true,
        'kpis' => [
            'total_recruiters' => $totalRecruiters,
            'active_recruiters' => $activeRecruiters,
            'team_leaders' => $teamLeaders,
            'total_clients' => $totalClients,
            'active_clients' => $activeClients,
            'active_jobs' => $activeJobs,
            'draft_jobs' => $draftJobs,
            'closed_jobs' => $closedJobs,
            'total_applications' => $totalApplications,
            'interviews' => $interviews,
            'offers' => $offers,
            'placements' => $placements,
            'monthly_revenue' => $monthlyRevenue,
            'pending_payments' => $pendingPayments,
            'active_subscriptions' => $activeSubs,
            'remaining_credits' => $remainingCredits,
            'resume_credits' => $remainingResumeCredits,
            'job_credits' => $remainingJobCredits
        ]
    ]);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'API Error: ' . $e->getMessage()]);
}
