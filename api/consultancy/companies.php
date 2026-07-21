<?php
/**
 * Rikso — Consultancy Companies API
 * Scoped to companies mapped to the active consultancy.
 */

require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Resolve consultancy_id from session
$consultancyId = (int)($_SESSION['consultancy_id'] ?? 0);
if (!$consultancyId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Consultancy ID is required']);
    exit();
}

try {
    // ── GET: List mapped companies with full statistics ────────────────────────
    if ($method === 'GET' && !$action) {
        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $cycle  = trim($_GET['cycle'] ?? '');

        $sql = "SELECT 
                    c.id,
                    c.company_name,
                    c.email,
                    c.phone,
                    c.website,
                    c.address,
                    c.gst_no AS gst_number,
                    c.logo_path,
                    c.status,
                    c.industry,
                    c.company_size,
                    c.payment_cycle,
                    c.payout_rate,
                    cc.id AS mapping_id,
                    COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.company_name = c.company_name), 0) AS total_jobs_count,
                    COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.company_name = c.company_name AND j.status = 'active'), 0) AS active_jobs_count,
                    COALESCE((SELECT COUNT(*) FROM jobs j WHERE j.company_name = c.company_name AND j.status = 'closed'), 0) AS closed_jobs_count,
                    COALESCE((SELECT COUNT(*) FROM job_applications ja JOIN jobs j ON ja.job_id = j.id WHERE j.company_name = c.company_name), 0) AS applications_count
                FROM consultancy_clients cc
                JOIN companies c ON cc.company_id = c.id
                WHERE cc.consultancy_id = :cid";

        $params = [':cid' => $consultancyId];

        if ($search) {
            $sql .= " AND (c.company_name LIKE :s OR c.email LIKE :s2)";
            $params[':s']  = "%$search%";
            $params[':s2'] = "%$search%";
        }
        if ($status) {
            $sql .= " AND c.status = :status";
            $params[':status'] = $status;
        }
        if ($cycle) {
            $sql .= " AND c.payment_cycle = :cycle";
            $params[':cycle'] = $cycle;
        }

        $sql .= " ORDER BY cc.id DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate aggregate statistics for the dashboard
        $totalCompanies = count($companies);
        $activeCompanies = 0;
        $totalJobs = 0;
        $activeJobs = 0;
        $totalSubmissions = 0;

        foreach ($companies as $comp) {
            if (strtolower($comp['status']) === 'active') {
                $activeCompanies++;
            }
            $totalJobs += (int)$comp['total_jobs_count'];
            $activeJobs += (int)$comp['active_jobs_count'];
            $totalSubmissions += (int)$comp['applications_count'];
        }

        echo json_encode([
            'success' => true,
            'data' => $companies,
            'stats' => [
                'total_companies' => $totalCompanies,
                'active_companies' => $activeCompanies,
                'total_jobs' => $totalJobs,
                'active_jobs' => $activeJobs,
                'total_submissions' => $totalSubmissions
            ]
        ]);
        exit();
    }

    // ── POST: Add/Register new client company and map to consultancy ───────────
    if ($method === 'POST' && ($action === 'create' || $action === 'add')) {
        $name    = trim($_POST['company_name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $website = trim($_POST['website'] ?? '');
        $gst     = trim($_POST['gst_number'] ?? '');
        $pan     = trim($_POST['pan_number'] ?? '');
        $ind     = trim($_POST['industry'] ?? 'Technology');
        $size    = trim($_POST['company_size'] ?? '');
        $cycle   = trim($_POST['payment_cycle'] ?? 'Immediate');
        $rate    = (float)($_POST['payout_rate'] ?? 0);
        $status  = trim($_POST['status'] ?? 'Active');
        $address = trim($_POST['address'] ?? '');

        if (!$name) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Company Name is required']);
            exit();
        }

        $conn->beginTransaction();

        // 1. Create company record
        $stmt = $conn->prepare("INSERT INTO companies 
            (company_name, email, phone, website, gst_no, industry, company_size, payment_cycle, payout_rate, status, address, created_at)
            VALUES (:name, :email, :phone, :website, :gst, :ind, :size, :cycle, :rate, :status, :address, NOW())");
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':website' => $website,
            ':gst' => $gst,
            ':ind' => $ind,
            ':size' => $size,
            ':cycle' => $cycle,
            ':rate' => $rate,
            ':status' => $status,
            ':address' => $address
        ]);
        $companyId = (int)$conn->lastInsertId();

        // 2. Map to active consultancy
        $stmtMap = $conn->prepare("INSERT INTO consultancy_clients (consultancy_id, company_id, client_name, contact_email, created_at) 
            VALUES (:cid, :comp_id, :name, :email, NOW())");
        $stmtMap->execute([
            ':cid' => $consultancyId,
            ':comp_id' => $companyId,
            ':name' => $name,
            ':email' => $email
        ]);

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Company profile created and mapped successfully!', 'company_id' => $companyId]);
        exit();
    }

    // ── POST: Edit/Update mapped company ───────────────────────────────────────
    if ($method === 'POST' && $action === 'update') {
        $id      = (int)($_POST['id'] ?? 0);
        $name    = trim($_POST['company_name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $website = trim($_POST['website'] ?? '');
        $gst     = trim($_POST['gst_number'] ?? '');
        $pan     = trim($_POST['pan_number'] ?? '');
        $ind     = trim($_POST['industry'] ?? 'Technology');
        $size    = trim($_POST['company_size'] ?? '');
        $cycle   = trim($_POST['payment_cycle'] ?? 'Immediate');
        $rate    = (float)($_POST['payout_rate'] ?? 0);
        $status  = trim($_POST['status'] ?? 'Active');
        $address = trim($_POST['address'] ?? '');

        if (!$id || !$name) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit();
        }

        // Verify mapping belongs to this consultancy
        $stmtChk = $conn->prepare("SELECT id FROM consultancy_clients WHERE consultancy_id = :cid AND company_id = :comp_id LIMIT 1");
        $stmtChk->execute([':cid' => $consultancyId, ':comp_id' => $id]);
        if (!$stmtChk->fetchColumn()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied to this company record']);
            exit();
        }

        $stmt = $conn->prepare("UPDATE companies SET
            company_name = :name,
            email = :email,
            phone = :phone,
            website = :website,
            gst_no = :gst,
            industry = :ind,
            company_size = :size,
            payment_cycle = :cycle,
            payout_rate = :rate,
            status = :status,
            address = :address
            WHERE id = :id");
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':website' => $website,
            ':gst' => $gst,
            ':ind' => $ind,
            ':size' => $size,
            ':cycle' => $cycle,
            ':rate' => $rate,
            ':status' => $status,
            ':address' => $address,
            ':id' => $id
        ]);

        // Also keep client mapping meta up to date
        $stmtMap = $conn->prepare("UPDATE consultancy_clients SET client_name = :name, contact_email = :email WHERE consultancy_id = :cid AND company_id = :comp_id");
        $stmtMap->execute([':name' => $name, ':email' => $email, ':cid' => $consultancyId, ':comp_id' => $id]);

        echo json_encode(['success' => true, 'message' => 'Company details updated successfully!']);
        exit();
    }

    // ── POST: Toggle status ────────────────────────────────────────────────────
    if ($method === 'POST' && $action === 'update_status') {
        $id     = (int)($_POST['id'] ?? 0);
        $status = trim($_POST['status'] ?? '');

        if (!$id || !in_array($status, ['Active', 'Inactive', 'Suspended'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid status parameters']);
            exit();
        }

        // Verify mapping belongs to this consultancy
        $stmtChk = $conn->prepare("SELECT id FROM consultancy_clients WHERE consultancy_id = :cid AND company_id = :comp_id LIMIT 1");
        $stmtChk->execute([':cid' => $consultancyId, ':comp_id' => $id]);
        if (!$stmtChk->fetchColumn()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied to this company record']);
            exit();
        }

        $stmt = $conn->prepare("UPDATE companies SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $status, ':id' => $id]);

        echo json_encode(['success' => true, 'message' => 'Company status updated successfully!']);
        exit();
    }

    // ── POST: Remove client mapping ────────────────────────────────────────────
    if ($method === 'POST' && $action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Company ID is required']);
            exit();
        }

        // Delete mapping from consultancy_clients
        $stmt = $conn->prepare("DELETE FROM consultancy_clients WHERE consultancy_id = :cid AND company_id = :comp_id");
        $stmt->execute([':cid' => $consultancyId, ':comp_id' => $id]);

        echo json_encode(['success' => true, 'message' => 'Client company association removed successfully!']);
        exit();
    }

    // ── GET: View Single Company Details ────────────────────────────────────────
    if ($method === 'GET' && $action === 'detail') {
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Company ID is required']);
            exit();
        }

        // Verify mapping belongs to this consultancy
        $stmtChk = $conn->prepare("SELECT id FROM consultancy_clients WHERE consultancy_id = :cid AND company_id = :comp_id LIMIT 1");
        $stmtChk->execute([':cid' => $consultancyId, ':comp_id' => $id]);
        if (!$stmtChk->fetchColumn()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied to this company profile']);
            exit();
        }

        $stmt = $conn->prepare("SELECT * FROM companies WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $company = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$company) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Company not found']);
            exit();
        }

        // Fetch jobs posted by this company
        $stmtJobs = $conn->prepare("SELECT id, job_title, status, created_at FROM jobs WHERE company_name = :cname ORDER BY id DESC");
        $stmtJobs->execute([':cname' => $company['company_name']]);
        $jobs = $stmtJobs->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'data' => array_merge($company, ['jobs' => $jobs])
        ]);
        exit();
    }

    // ── GET: Team Management — recruiters assigned to a specific company ───────
    if ($method === 'GET' && $action === 'team') {
        $companyId = (int)($_GET['company_id'] ?? 0);
        // Verify this company is mapped to this consultancy
        $stmtChk = $conn->prepare("SELECT id FROM consultancy_clients WHERE consultancy_id = :cid AND company_id = :comp_id LIMIT 1");
        $stmtChk->execute([':cid' => $consultancyId, ':comp_id' => $companyId]);
        if (!$stmtChk->fetchColumn()) {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit();
        }
        // Fetch recruiters from consultancy_team (mapped to this consultancy)
        $stmt = $conn->prepare("
            SELECT u.id, u.full_name, u.email, ct.base_salary, ct.commission_percent,
                   (SELECT COUNT(*) FROM jobs j WHERE j.user_id = u.id AND j.status = 'active') AS active_jobs,
                   (SELECT COUNT(*) FROM job_applications ja JOIN jobs j ON ja.job_id = j.id WHERE j.user_id = u.id) AS candidates,
                   (SELECT COUNT(*) FROM job_applications ja JOIN jobs j ON ja.job_id = j.id WHERE j.user_id = u.id AND ja.status = 'Hired') AS placements
            FROM consultancy_team ct
            JOIN users u ON ct.user_id = u.id
            WHERE ct.consultancy_id = :cid
            ORDER BY u.full_name
        ");
        $stmt->execute([':cid' => $consultancyId]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit();
    }

    // ── GET: Job Management — jobs posted under a specific company ─────────────
    if ($method === 'GET' && $action === 'jobs') {
        $companyId = (int)($_GET['company_id'] ?? 0);
        $stmtChk = $conn->prepare("SELECT company_name FROM companies c JOIN consultancy_clients cc ON cc.company_id = c.id WHERE cc.consultancy_id = :cid AND c.id = :comp_id LIMIT 1");
        $stmtChk->execute([':cid' => $consultancyId, ':comp_id' => $companyId]);
        $compName = $stmtChk->fetchColumn();
        if (!$compName) {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit();
        }
        $stmt = $conn->prepare("
            SELECT j.id, j.job_title AS title, j.department, j.status, j.created_at,
                   u.full_name AS recruiter_name,
                   (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_id = j.id) AS submissions_count
            FROM jobs j
            LEFT JOIN users u ON j.user_id = u.id
            WHERE j.company_name = :cname
            ORDER BY j.id DESC
        ");
        $stmt->execute([':cname' => $compName]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit();
    }

    // ── GET: Candidates — applications from jobs under a specific company ───────
    if ($method === 'GET' && $action === 'candidates') {
        $companyId = (int)($_GET['company_id'] ?? 0);
        $stmtChk = $conn->prepare("SELECT company_name FROM companies c JOIN consultancy_clients cc ON cc.company_id = c.id WHERE cc.consultancy_id = :cid AND c.id = :comp_id LIMIT 1");
        $stmtChk->execute([':cid' => $consultancyId, ':comp_id' => $companyId]);
        $compName = $stmtChk->fetchColumn();
        if (!$compName) {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit();
        }
        $stmt = $conn->prepare("
            SELECT ja.id, ja.status, ja.updated_at,
                   c.full_name AS candidate_name, c.email AS candidate_email,
                   u.full_name AS recruiter_name,
                   j.job_title AS job_title
            FROM job_applications ja
            JOIN candidates c ON ja.candidate_id = c.id
            JOIN jobs j ON ja.job_id = j.id
            LEFT JOIN users u ON j.user_id = u.id
            WHERE j.company_name = :cname
            ORDER BY ja.id DESC
            LIMIT 200
        ");
        $stmt->execute([':cname' => $compName]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit();
    }

    // ── GET: Billing — invoices for a specific mapped company ──────────────────
    if ($method === 'GET' && $action === 'billing') {
        $companyId = (int)($_GET['company_id'] ?? 0);
        $stmtChk = $conn->prepare("SELECT id FROM consultancy_clients WHERE consultancy_id = :cid AND company_id = :comp_id LIMIT 1");
        $stmtChk->execute([':cid' => $consultancyId, ':comp_id' => $companyId]);
        if (!$stmtChk->fetchColumn()) {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit();
        }
        // Try subscriptions/invoices table if it exists
        try {
            $stmt = $conn->prepare("
                SELECT id, subscription_plan AS subscription_detail, amount, gst_amount,
                       (amount + gst_amount) AS total_amount, payment_status AS status, due_date
                FROM subscriptions
                WHERE company_id = :comp_id
                ORDER BY id DESC
                LIMIT 50
            ");
            $stmt->execute([':comp_id' => $companyId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $ex) {
            $rows = []; // Table doesn't exist yet
        }
        echo json_encode(['success' => true, 'data' => $rows]);
        exit();
    }

    // ── GET: Report — filterable summary report for companies under consultancy ─
    if ($method === 'GET' && $action === 'report') {
        $type      = $_GET['report_type'] ?? 'company';
        $companyId = (int)($_GET['company_id'] ?? 0);
        $from      = trim($_GET['from'] ?? '');

        // Base: all company names under this consultancy
        $stmtNames = $conn->prepare("SELECT c.id, c.company_name FROM companies c JOIN consultancy_clients cc ON cc.company_id = c.id WHERE cc.consultancy_id = :cid ORDER BY c.company_name");
        $stmtNames->execute([':cid' => $consultancyId]);
        $compMap = $stmtNames->fetchAll(PDO::FETCH_KEY_PAIR);
        $compNames = array_values($compMap);

        if ($companyId && isset($compMap[$companyId])) {
            $compNames = [$compMap[$companyId]];
        }

        $placeholders = implode(',', array_fill(0, count($compNames), '?'));
        $data = [];

        if ($type === 'company') {
            $sql = "SELECT c.id, c.company_name AS 'Company', c.email AS 'Email', c.industry AS 'Industry',
                           c.status AS 'Status', c.payment_cycle AS 'Payment Cycle', c.payout_rate AS 'Payout Rate %'
                    FROM companies c JOIN consultancy_clients cc ON cc.company_id = c.id
                    WHERE cc.consultancy_id = ?";
            $params = [$consultancyId];
            if ($from) { $sql .= " AND c.created_at >= ?"; $params[] = $from; }
            if ($companyId) { $sql .= " AND c.id = ?"; $params[] = $companyId; }
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($type === 'job' && $compNames) {
            $sql = "SELECT j.id AS 'Job ID', j.job_title AS 'Title', j.department AS 'Department',
                           j.status AS 'Status', j.company_name AS 'Company', j.created_at AS 'Posted On'
                    FROM jobs j
                    WHERE j.company_name IN ($placeholders)";
            $params = $compNames;
            if ($from) { $sql .= " AND j.created_at >= ?"; $params[] = $from; }
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($type === 'candidate' && $compNames) {
            $sql = "SELECT ja.id AS 'App ID', c.full_name AS 'Candidate', c.email AS 'Email',
                           j.job_title AS 'Job', j.company_name AS 'Company',
                           ja.status AS 'Status', ja.updated_at AS 'Last Updated'
                    FROM job_applications ja
                    JOIN candidates c ON ja.candidate_id = c.id
                    JOIN jobs j ON ja.job_id = j.id
                    WHERE j.company_name IN ($placeholders)";
            $params = $compNames;
            if ($from) { $sql .= " AND ja.updated_at >= ?"; $params[] = $from; }
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $data = [];
        }

        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action request']);


} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
