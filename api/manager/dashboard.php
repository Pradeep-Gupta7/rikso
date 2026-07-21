<?php
/**
 * Rikso — Manager Dashboard KPI Stats API
 * GET /api/manager/dashboard.php
 * Returns all dashboard card metrics from live MySQL data.
 */

require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB offline']);
    exit();
}

try {
    $today     = date('Y-m-d');
    $monthStart = date('Y-m-01');
    $weekEnd    = date('Y-m-d', strtotime('+7 days'));

    $sql = "SELECT
        /* Recruiter Stats */
        (SELECT COUNT(*) FROM `users` WHERE `role` = 'recruiter' AND `recruiter_status` = 'active') AS active_recruiters,
        (SELECT COUNT(*) FROM `users` WHERE `role` = 'recruiter' AND `recruiter_status` = 'suspended') AS suspended_recruiters,
        (SELECT COUNT(*) FROM `users` WHERE `role` = 'recruiter') AS total_recruiters,

        /* Job Stats */
        (SELECT COUNT(*) FROM `jobs` WHERE `status` = 'Active') AS active_jobs,
        (SELECT COUNT(*) FROM `jobs` WHERE `status` = 'Draft') AS draft_jobs,
        (SELECT COUNT(*) FROM `jobs` WHERE DATE(`updated_at`) BETWEEN :today AND :week_end AND `status` = 'Active') AS jobs_closing_soon,

        /* Application Stats */
        (SELECT COUNT(*) FROM `job_applications`) AS total_applications,
        (SELECT COUNT(*) FROM `job_applications` WHERE DATE(`created_at`) = :today2) AS applications_today,

        /* Interview Stats */
        (SELECT COUNT(*) FROM `interviews` WHERE DATE(`interview_date`) = :today3) AS interviews_today,
        (SELECT COUNT(*) FROM `interviews` WHERE `status` = 'scheduled') AS interviews_scheduled,

        /* Offer & Placement Stats */
        (SELECT COUNT(*) FROM `offers` WHERE `status` = 'sent') AS offers_pending,
        (SELECT COUNT(*) FROM `offers` WHERE `status` = 'accepted' AND DATE(`created_at`) >= :month_start) AS placements_month,
        (SELECT COUNT(*) FROM `offers` WHERE `status` = 'accepted') AS total_placements,

        /* Performance Metrics */
        (SELECT ROUND(
            (COUNT(CASE WHEN o.status = 'accepted' THEN 1 END) / NULLIF(COUNT(a.id), 0)) * 100, 1
        ) FROM `job_applications` a LEFT JOIN `offers` o ON a.id = o.application_id) AS team_success_rate,

        /* Time to hire: avg days from application to offer acceptance */
        (SELECT ROUND(AVG(DATEDIFF(o.created_at, a.created_at)), 1)
         FROM `offers` o JOIN `job_applications` a ON o.application_id = a.id
         WHERE o.status = 'accepted') AS avg_time_to_hire,

        /* Candidates joining today */
        (SELECT COUNT(*) FROM `offers` WHERE `status` = 'accepted' AND DATE(`joined_date`) = :today4) AS joining_today,

        /* Pending feedback (interviews completed, no offer yet) */
        (SELECT COUNT(*) FROM `interviews` i
         LEFT JOIN `offers` o ON i.application_id = o.application_id
         WHERE i.status = 'completed' AND o.id IS NULL) AS pending_feedback,

        /* SLA alerts: jobs older than 30 days still active */
        (SELECT COUNT(*) FROM `jobs` WHERE `status` = 'Active'
         AND DATEDIFF(NOW(), `created_at`) > 30) AS sla_alerts
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':today'       => $today,
        ':today2'      => $today,
        ':today3'      => $today,
        ':today4'      => $today,
        ':week_end'    => $weekEnd,
        ':month_start' => $monthStart,
    ]);

    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Recruiter productivity: avg applications per recruiter
    $rec = $conn->query("SELECT COUNT(*) FROM users WHERE role='recruiter' AND recruiter_status='active'")->fetchColumn();
    $apps = $conn->query("SELECT COUNT(*) FROM job_applications")->fetchColumn();
    $productivity = $rec > 0 ? round($apps / $rec, 1) : 0;

    // Recruiter utilization: recruiters with active job assignment
    $utilized = $conn->query(
        "SELECT COUNT(DISTINCT jr.user_id) FROM job_recruiters jr
         JOIN jobs j ON jr.job_id = j.id WHERE j.status = 'Active'"
    )->fetchColumn();
    $utilization = $rec > 0 ? round(($utilized / $rec) * 100, 1) : 0;

    echo json_encode([
        'success' => true,
        'data'    => [
            'active_recruiters'   => (int)$stats['active_recruiters'],
            'suspended_recruiters'=> (int)$stats['suspended_recruiters'],
            'total_recruiters'    => (int)$stats['total_recruiters'],
            'active_jobs'         => (int)$stats['active_jobs'],
            'draft_jobs'          => (int)$stats['draft_jobs'],
            'jobs_closing_soon'   => (int)$stats['jobs_closing_soon'],
            'total_applications'  => (int)$stats['total_applications'],
            'applications_today'  => (int)$stats['applications_today'],
            'interviews_today'    => (int)$stats['interviews_today'],
            'interviews_scheduled'=> (int)$stats['interviews_scheduled'],
            'offers_pending'      => (int)$stats['offers_pending'],
            'placements_month'    => (int)$stats['placements_month'],
            'total_placements'    => (int)$stats['total_placements'],
            'team_success_rate'   => (float)($stats['team_success_rate'] ?? 0),
            'avg_time_to_hire'    => (float)($stats['avg_time_to_hire'] ?? 0),
            'joining_today'       => (int)$stats['joining_today'],
            'pending_feedback'    => (int)$stats['pending_feedback'],
            'sla_alerts'          => (int)$stats['sla_alerts'],
            'recruiter_productivity' => $productivity,
            'recruiter_utilization'  => $utilization,
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
