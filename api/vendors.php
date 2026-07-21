<?php
/**
 * Rikso REST API — GET Vendors
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../repositories/VmsRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection offline']);
    exit();
}

try {
    $vmsRepo = new VmsRepository($conn);
    
    // Auth & Scope Resolution
    $userRole = $_SESSION['role'] ?? 'guest';
    $sessionUserId = $_SESSION['user_id'] ?? 0;
    
    $companyId = 0;
    if ($userRole === 'employer' || $userRole === 'manager') {
        $stmt = $conn->prepare("SELECT id FROM companies WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $sessionUserId]);
        $companyId = (int)$stmt->fetchColumn();
    }

    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

    if ($id) {
        // Fetch detailed profile for a single vendor
        $vendor = $vmsRepo->getVendorById($id);
        if (!$vendor) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Vendor not found']);
            exit();
        }

        // Validate Access: Managers can only view vendors mapped to their company
        if ($companyId > 0) {
            $stmtChk = $conn->prepare("
                SELECT COUNT(*) FROM vendor_client_mapping 
                WHERE vendor_id = :vid AND company_id = :cid AND status = 'active'
            ");
            $stmtChk->execute(['vid' => $id, 'cid' => $companyId]);
            if ((int)$stmtChk->fetchColumn() === 0) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Unauthorized access to this vendor profile.']);
                exit();
            }
        }

        // Load sub-resources for Vendor Profile view
        $documents = $vmsRepo->getDocuments($id);
        $notes     = $vmsRepo->getNotes($id);
        $timeline  = $vmsRepo->getTimeline($id);

        // Fetch performance stats specific to this vendor
        $stmtPerf = $conn->prepare("
            SELECT 
                COALESCE((SELECT COUNT(*) FROM vendor_job_assignments ja WHERE ja.vendor_id = :v1), 0) AS total_jobs,
                COALESCE((SELECT COUNT(*) FROM vendor_job_assignments ja WHERE ja.vendor_id = :v2 AND ja.status = 'Open'), 0) AS active_jobs,
                COALESCE((SELECT COUNT(*) FROM vendor_job_assignments ja WHERE ja.vendor_id = :v3 AND ja.status = 'Closed'), 0) AS closed_jobs,
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = :v4), 0) AS submissions,
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = :v5 AND s.current_stage = 'Interview Scheduled'), 0) AS interviews,
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = :v6 AND s.current_stage = 'Offered'), 0) AS offers,
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = :v7 AND s.current_stage = 'Joined'), 0) AS placements
        ");
        $stmtPerf->execute([
            'v1' => $id, 'v2' => $id, 'v3' => $id, 'v4' => $id, 'v5' => $id, 'v6' => $id, 'v7' => $id
        ]);
        $perf = $stmtPerf->fetch(PDO::FETCH_ASSOC);
        $subs = (int)$perf['submissions'];
        $perf['success_rate'] = $subs > 0 ? round(((int)$perf['placements'] / $subs) * 100, 1) : 0;

        echo json_encode([
            'success' => true,
            'data' => array_merge($vendor, [
                'documents'   => $documents,
                'notes'       => $notes,
                'timeline'    => $timeline,
                'performance' => $perf
            ])
        ]);
    } else {
        // List vendors (respect company mapping for managers)
        if ($companyId > 0) {
            $stmt = $conn->prepare("
                SELECT v.*, u.full_name AS contact_person, u.email
                FROM vendors v
                JOIN users u ON v.user_id = u.id
                JOIN vendor_client_mapping m ON m.vendor_id = v.id
                WHERE v.deleted_at IS NULL AND m.company_id = :cid AND m.status = 'active'
                ORDER BY v.id DESC
            ");
            $stmt->execute(['cid' => $companyId]);
            $vendors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $vendors = $vmsRepo->getVendorsList();
        }

        echo json_encode(['success' => true, 'data' => $vendors]);
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error querying vendors: ' . $e->getMessage()]);
}

