<?php
/**
 * Rikso REST API — Get Dashboard Statistics
 * Returns the 17 KPI metrics in a single optimized query execution.
 */

require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!$conn) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection offline',
        'error' => $db_connection_error
    ]);
    exit();
}

try {
    // Single cohesive super-optimized query aggregating all 17 KPI statistics
    $sql = "SELECT
        (SELECT COUNT(*) FROM `users`) AS total_users,
        (SELECT COUNT(*) FROM `users` WHERE `role` = 'candidate') AS total_candidates,
        (SELECT COUNT(*) FROM `users` WHERE `role` = 'recruiter') AS total_recruiters,
        (SELECT COUNT(*) FROM `users` WHERE `role` = 'employer') AS total_companies,
        (SELECT COUNT(*) FROM `consultancies`) AS total_consultancies,
        (SELECT COUNT(*) FROM `users` WHERE `role` = 'vendor') AS total_vendors,
        (SELECT COUNT(*) FROM `jobs` WHERE `status` = 'active') AS active_jobs,
        (SELECT COUNT(*) FROM `job_applications`) AS total_applications,
        (SELECT COUNT(*) FROM `interviews`) AS total_interviews,
        (SELECT COUNT(*) FROM `offers` WHERE `status` = 'accepted') AS total_placements,
        (SELECT COUNT(DISTINCT company_id) FROM `subscriptions` s JOIN `subscription_plans` p ON s.plan_id = p.id WHERE s.status = 'active' AND p.product_type = 'ats') AS active_ats_clients,
        (SELECT COUNT(DISTINCT company_id) FROM `subscriptions` s JOIN `subscription_plans` p ON s.plan_id = p.id WHERE s.status = 'active' AND p.product_type = 'vms') AS active_vms_clients,
        (SELECT COUNT(DISTINCT company_id) FROM `subscriptions` s JOIN `subscription_plans` p ON s.plan_id = p.id WHERE s.status = 'active' AND p.product_type = 'talent_cloud') AS talent_cloud_subscribers,
        (SELECT COALESCE(SUM(`amount`), 0.00) FROM `payments` WHERE `status` = 'completed') AS revenue_generated,
        (SELECT COALESCE(SUM(`total_amount`), 0.00) FROM `invoices` WHERE `status` = 'unpaid') AS pending_payments,
        (SELECT COUNT(*) FROM `subscriptions` WHERE `status` = 'trial') AS trial_users,
        (SELECT (COUNT(CASE WHEN o.status = 'accepted' THEN 1 END) / NULLIF(COUNT(a.id), 0)) * 100 FROM `job_applications` a LEFT JOIN `offers` o ON a.id = o.application_id) AS conversion_rate";

    $stmt = $conn->query($sql);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Format output types correctly
    $response = [
        'success' => true,
        'data' => [
            'total_users' => (int)$stats['total_users'],
            'total_candidates' => (int)$stats['total_candidates'],
            'total_recruiters' => (int)$stats['total_recruiters'],
            'total_companies' => (int)$stats['total_companies'],
            'total_consultancies' => (int)$stats['total_consultancies'],
            'total_vendors' => (int)$stats['total_vendors'],
            'active_jobs' => (int)$stats['active_jobs'],
            'total_applications' => (int)$stats['total_applications'],
            'total_interviews' => (int)$stats['total_interviews'],
            'total_placements' => (int)$stats['total_placements'],
            'active_ats_clients' => (int)$stats['active_ats_clients'],
            'active_vms_clients' => (int)$stats['active_vms_clients'],
            'talent_cloud_subscribers' => (int)$stats['talent_cloud_subscribers'],
            'revenue_generated' => (float)$stats['revenue_generated'],
            'pending_payments' => (float)$stats['pending_payments'],
            'trial_users' => (int)$stats['trial_users'],
            'conversion_rate' => $stats['conversion_rate'] !== null ? round((float)$stats['conversion_rate'], 1) : 0.0
        ]
    ];

    echo json_encode($response);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error querying dashboard statistics',
        'error' => $e->getMessage()
    ]);
}
