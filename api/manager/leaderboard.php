<?php
/**
 * Rikso — Manager Performance Leaderboard API
 * GET /api/manager/leaderboard.php
 * Returns sorted recruiter performance data + monthly charts.
 */

require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB offline']);
    exit();
}

try {
    $monthStart = date('Y-m-01');
    $orderBy    = $_GET['order_by'] ?? 'placements';
    $allowed    = ['placements', 'applications_managed', 'interviews_conducted', 'offers_released'];
    if (!in_array($orderBy, $allowed)) $orderBy = 'placements';

    // Leaderboard query
    $sql = "SELECT
        u.id,
        u.full_name,
        u.recruiter_status,
        u.last_login,
        'General' AS department,
        (SELECT COUNT(*) FROM job_recruiters jr JOIN jobs j ON jr.job_id = j.id WHERE jr.user_id = u.id AND j.status = 'Active') AS active_jobs,
        (SELECT COUNT(*) FROM job_applications ja WHERE ja.recruiter_id = u.id) AS applications_managed,
        (SELECT COUNT(*) FROM interviews i JOIN job_applications ja ON i.application_id = ja.id WHERE ja.recruiter_id = u.id) AS interviews_conducted,
        (SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id WHERE ja.recruiter_id = u.id) AS offers_released,
        (SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id WHERE ja.recruiter_id = u.id AND o.status = 'accepted') AS placements,
        (SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id WHERE ja.recruiter_id = u.id AND o.status = 'accepted' AND DATE(o.created_at) >= :ms) AS placements_month
    FROM users u
    LEFT JOIN recruiter_profiles rp ON rp.user_id = u.id
    WHERE u.role = 'recruiter'
    ORDER BY $orderBy DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':ms' => $monthStart]);
    $leaderboard = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($leaderboard as &$r) {
        $apps   = (int)$r['applications_managed'];
        $placed = (int)$r['placements'];
        $intv   = (int)$r['interviews_conducted'];
        $offers = (int)$r['offers_released'];
        $r['success_rate']       = $apps > 0 ? round(($placed / $apps) * 100, 1) : 0;
        $r['interview_conversion']= $intv > 0 ? round(($offers / $intv) * 100, 1) : 0;
        $r['offer_conversion']   = $offers > 0 ? round(($placed / $offers) * 100, 1) : 0;
        $r['productivity_score'] = round(($placed * 3 + $intv * 2 + $apps), 0);
    }

    // Monthly hiring trend (last 6 months)
    $trend = $conn->query("
        SELECT DATE_FORMAT(o.created_at, '%b %Y') AS month_label,
               COUNT(*) AS placements
        FROM offers o
        WHERE o.status = 'accepted'
        AND o.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY YEAR(o.created_at), MONTH(o.created_at)
        ORDER BY o.created_at ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Monthly applications trend
    $appsTrend = $conn->query("
        SELECT DATE_FORMAT(created_at, '%b %Y') AS month_label,
               COUNT(*) AS applications
        FROM job_applications
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY YEAR(created_at), MONTH(created_at)
        ORDER BY created_at ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'      => true,
        'leaderboard'  => $leaderboard,
        'hiring_trend' => $trend,
        'apps_trend'   => $appsTrend,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
