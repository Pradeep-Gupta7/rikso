<?php
/**
 * Rikso Recruiter API — Vendor Performance
 * GET /api/recruiter/vendor_performance.php
 * Returns per-vendor performance metrics scoped to the recruiter's company.
 * Also supports ?chart=monthly_submissions&vendor_id=N for chart data.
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
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
    exit();
}

try {
    // Recruiter's job IDs
    $stmtJobIds = $conn->prepare("SELECT job_id FROM job_recruiters WHERE user_id = :uid");
    $stmtJobIds->execute(['uid' => $userId]);
    $jobIds = $stmtJobIds->fetchAll(PDO::FETCH_COLUMN);

    if (empty($jobIds)) {
        echo json_encode(['success' => true, 'data' => [], 'chart_data' => []]);
        exit();
    }

    $in = implode(',', array_fill(0, count($jobIds), '?'));

    // ── Chart: Monthly submissions trend (last 6 months) ──────────────────
    $chart = trim($_GET['chart'] ?? '');
    if ($chart === 'monthly_submissions') {
        $stmt = $conn->prepare("
            SELECT
                DATE_FORMAT(s.created_at, '%Y-%m') AS month_label,
                COUNT(*) AS total_submissions,
                SUM(s.current_stage = 'Shortlisted') AS shortlisted,
                SUM(s.current_stage = 'Interview Scheduled') AS interviews,
                SUM(s.current_stage = 'Offered') AS offers,
                SUM(s.current_stage = 'Joined') AS placements
            FROM vendor_submissions s
            WHERE s.job_id IN ({$in})
              AND s.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(s.created_at, '%Y-%m')
            ORDER BY month_label ASC
        ");
        $stmt->execute($jobIds);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit();
    }

    // ── Per-vendor performance table ──────────────────────────────────────
    $stmt = $conn->prepare("
        SELECT
            v.id,
            v.agency_name,
            v.contact_person,
            u.email,
            v.status,
            v.rating,
            COALESCE(COUNT(DISTINCT ja.id), 0) AS jobs_assigned,
            COALESCE(COUNT(s.id), 0) AS submissions,
            COALESCE(SUM(s.current_stage = 'Shortlisted'), 0) AS shortlisted,
            COALESCE(SUM(s.current_stage = 'Interview Scheduled'), 0) AS interviews,
            COALESCE(SUM(s.current_stage = 'Offered'), 0) AS offers,
            COALESCE(SUM(s.current_stage = 'Joined'), 0) AS placements,
            COALESCE(SUM(s.current_stage = 'Rejected'), 0) AS rejections,
            MIN(s.created_at) AS first_submission_at
        FROM vendors v
        JOIN users u ON u.id = v.user_id
        JOIN vendor_job_assignments ja ON ja.vendor_id = v.id AND ja.job_id IN ({$in})
        LEFT JOIN vendor_submissions s ON s.vendor_id = v.id AND s.job_id IN ({$in})
        WHERE v.deleted_at IS NULL
        GROUP BY v.id
        ORDER BY placements DESC, submissions DESC
    ");
    $stmt->execute(array_merge($jobIds, $jobIds));
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$row) {
        $subs = (int)$row['submissions'];
        $row['success_rate']   = $subs > 0 ? round(((int)$row['placements'] / $subs) * 100, 1) : 0.0;
        $row['rejection_rate'] = $subs > 0 ? round(((int)$row['rejections'] / $subs) * 100, 1) : 0.0;
        // Average response time (days from assignment to first submission)
        if ($row['first_submission_at'] && !empty($row['jobs_assigned'])) {
            $row['avg_response_days'] = null; // Would need assignment date per vendor — left as null
        } else {
            $row['avg_response_days'] = null;
        }
    }

    echo json_encode(['success' => true, 'data' => $rows]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
