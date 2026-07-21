<?php
/**
 * Rikso — Manager Targets API
 * GET  /api/manager/targets.php         → Fetch KPI targets
 * POST /api/manager/targets.php?action=save → Save/update a target
 */

require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!$conn) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'DB offline']); exit(); }

$method  = $_SERVER['REQUEST_METHOD'];
$action  = $_GET['action'] ?? '';
$mgId    = (int)($_SESSION['user_id'] ?? 14); // Default manager ID

if ($method === 'GET') {
    try {
        $period = $_GET['period'] ?? 'monthly';
        $label  = $_GET['label'] ?? date('Y-m');
        $stmt   = $conn->prepare("SELECT * FROM manager_targets WHERE manager_id = :mid AND period = :p AND period_label = :l ORDER BY kpi ASC");
        $stmt->execute([':mid' => $mgId, ':p' => $period, ':l' => $label]);
        $targets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Attach achieved values dynamically
        $achieved = getAchievedValues($conn, $label);
        foreach ($targets as &$t) {
            $t['achieved_value'] = $achieved[$t['kpi']] ?? 0;
            $t['completion_pct'] = $t['target_value'] > 0
                ? min(100, round(($t['achieved_value'] / $t['target_value']) * 100, 1))
                : 0;
        }

        echo json_encode(['success' => true, 'data' => $targets, 'achieved' => $achieved]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

if ($method === 'POST' && $action === 'save') {
    $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $period = $input['period'] ?? 'monthly';
    $label  = $input['label'] ?? date('Y-m');
    $kpi    = $input['kpi'] ?? '';
    $target = (int)($input['target_value'] ?? 0);

    if (!$kpi || !$target) {
        echo json_encode(['success' => false, 'message' => 'Missing kpi or target_value']);
        exit();
    }

    try {
        $conn->prepare("INSERT INTO manager_targets (manager_id, period, period_label, kpi, target_value)
            VALUES (:mid, :p, :l, :k, :t)
            ON DUPLICATE KEY UPDATE target_value = :t2, updated_at = NOW()")
        ->execute([':mid'=>$mgId, ':p'=>$period, ':l'=>$label, ':k'=>$kpi, ':t'=>$target, ':t2'=>$target]);
        echo json_encode(['success' => true, 'message' => 'Target saved']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

function getAchievedValues(PDO $conn, string $label): array {
    [$year, $month] = array_pad(explode('-', $label), 2, null);
    $monthStart = "$year-$month-01";
    $monthEnd   = date('Y-m-t', strtotime($monthStart));

    $placements   = (int)$conn->query("SELECT COUNT(*) FROM offers WHERE status='accepted' AND created_at BETWEEN '$monthStart' AND '$monthEnd'")->fetchColumn();
    $applications = (int)$conn->query("SELECT COUNT(*) FROM job_applications WHERE created_at BETWEEN '$monthStart' AND '$monthEnd'")->fetchColumn();
    $interviews   = (int)$conn->query("SELECT COUNT(*) FROM interviews WHERE interview_date BETWEEN '$monthStart' AND '$monthEnd'")->fetchColumn();
    $offers       = (int)$conn->query("SELECT COUNT(*) FROM offers WHERE created_at BETWEEN '$monthStart' AND '$monthEnd'")->fetchColumn();
    $jobs_filled  = (int)$conn->query("SELECT COUNT(*) FROM jobs WHERE status='Closed' AND updated_at BETWEEN '$monthStart' AND '$monthEnd'")->fetchColumn();

    return [
        'placements'   => $placements,
        'applications' => $applications,
        'interviews'   => $interviews,
        'offers'       => $offers,
        'jobs_filled'  => $jobs_filled,
    ];
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
