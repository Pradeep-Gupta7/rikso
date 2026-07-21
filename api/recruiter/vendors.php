<?php
/**
 * Rikso Recruiter API — Vendors List (company-scoped)
 * GET /api/recruiter/vendors.php
 * Returns vendors mapped to the recruiter's company with live stats.
 *
 * Query params:
 *   search   — filter by agency_name or contact_person
 *   status   — Approved | Pending | Suspended | Rejected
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
    // Resolve company from this recruiter's jobs
    $stmtEmp = $conn->prepare("
        SELECT DISTINCT j.employer_id
        FROM jobs j
        JOIN job_recruiters jr ON jr.job_id = j.id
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

    $search = trim($_GET['search'] ?? '');
    $status = trim($_GET['status'] ?? '');

    // Build the vendor list query
    // If company mapped: filter via vendor_client_mapping; otherwise return all approved vendors
    $params = [];
    $where  = ["v.deleted_at IS NULL"];

    if ($companyId) {
        $where[]  = "EXISTS (SELECT 1 FROM vendor_client_mapping m WHERE m.vendor_id = v.id AND m.company_id = :cid AND m.status = 'active')";
        $params['cid'] = $companyId;
    }

    if ($search !== '') {
        $where[] = "(v.agency_name LIKE :search OR v.contact_person LIKE :search OR u.full_name LIKE :search)";
        $params['search'] = "%{$search}%";
    }

    if ($status !== '') {
        $where[] = "v.status = :status";
        $params['status'] = $status;
    }

    $whereClause = 'WHERE ' . implode(' AND ', $where);

    $sql = "
        SELECT
            v.id, v.agency_name, v.contact_person, v.mobile,
            u.full_name AS contact_user_name, u.email,
            v.status, v.rating, v.vendor_code, v.city, v.industries,
            COALESCE((SELECT COUNT(DISTINCT ja.job_id) FROM vendor_job_assignments ja WHERE ja.vendor_id = v.id AND ja.status = 'Open'), 0) AS active_jobs,
            COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = v.id), 0) AS candidates_submitted,
            COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = v.id AND s.current_stage = 'Joined'), 0) AS placements,
            COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = v.id), 0) AS total_submissions
        FROM vendors v
        JOIN users u ON u.id = v.user_id
        {$whereClause}
        ORDER BY v.agency_name ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $vendors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Compute success_rate
    foreach ($vendors as &$row) {
        $subs = (int)$row['total_submissions'];
        $row['success_rate'] = $subs > 0
            ? round(((int)$row['placements'] / $subs) * 100, 1)
            : 0.0;
        unset($row['total_submissions']);
    }

    echo json_encode(['success' => true, 'data' => $vendors]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
