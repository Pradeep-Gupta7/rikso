<?php
/**
 * Rikso REST API — Consultancy Vendor Management System (VMS)
 * GET/POST /api/consultancy/vms.php
 */
require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$consultancyId = $_SESSION['consultancy_id'] ?? $_REQUEST['consultancy_id'] ?? null;

if (!$consultancyId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Consultancy ID is required.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    // Get consultancy owner user_id
    $stmtC = $conn->prepare("SELECT user_id FROM consultancies WHERE id = :cid LIMIT 1");
    $stmtC->execute(['cid' => $consultancyId]);
    $ownerUserId = (int)$stmtC->fetchColumn();

    if ($method === 'GET') {
        $type = $_GET['type'] ?? 'vendors';

        if ($type === 'vendors') {
            // Fetch list of vendors
            $stmt = $conn->query("SELECT * FROM vendors ORDER BY id DESC");
            $vendors = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $vendors]);
            exit();
        }

        if ($type === 'assignments') {
            // Fetch assignments mapped to jobs owned by consultancy
            $stmt = $conn->prepare("
                SELECT vja.*, j.job_title, v.agency_name, v.contact_person
                FROM vendor_job_assignments vja
                JOIN jobs j ON vja.job_id = j.id
                JOIN vendors v ON vja.vendor_id = v.id
                WHERE j.employer_id = :owner
                ORDER BY vja.id DESC
            ");
            $stmt->execute(['owner' => $ownerUserId]);
            $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $assignments]);
            exit();
        }

        if ($type === 'submissions') {
            // Fetch candidate submissions made by vendors for jobs owned by consultancy
            $stmt = $conn->prepare("
                SELECT vs.*, j.job_title, v.agency_name
                FROM vendor_submissions vs
                JOIN jobs j ON vs.job_id = j.id
                JOIN vendors v ON vs.vendor_id = v.id
                WHERE j.employer_id = :owner
                ORDER BY vs.id DESC
            ");
            $stmt->execute(['owner' => $ownerUserId]);
            $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $submissions]);
            exit();
        }

        if ($type === 'payments') {
            // Fetch payments to vendors
            $stmt = $conn->prepare("
                SELECT vp.*, v.agency_name
                FROM vendor_payments vp
                JOIN vendors v ON vp.vendor_id = v.id
                WHERE vp.vendor_id IN (
                    SELECT DISTINCT vendor_id 
                    FROM vendor_job_assignments vja
                    JOIN jobs j ON vja.job_id = j.id
                    WHERE j.employer_id = :owner
                )
                ORDER BY vp.id DESC
            ");
            $stmt->execute(['owner' => $ownerUserId]);
            $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $payments]);
            exit();
        }
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'assign') {
            $vendorId = (int)$_POST['vendor_id'];
            $jobId = (int)$_POST['job_id'];
            $priority = $_POST['priority'] ?? 'Medium';

            if (!$vendorId || !$jobId) {
                echo json_encode(['success' => false, 'message' => 'Vendor and Job are required.']);
                exit();
            }

            // Verify job belongs to consultancy owner
            $stmtJob = $conn->prepare("SELECT employer_id FROM jobs WHERE id = :id LIMIT 1");
            $stmtJob->execute(['id' => $jobId]);
            $empId = (int)$stmtJob->fetchColumn();

            if ($empId !== $ownerUserId) {
                echo json_encode(['success' => false, 'message' => 'Access Denied to this Job.']);
                exit();
            }

            // Find matching company mapping if any
            $stmtComp = $conn->prepare("SELECT id FROM companies WHERE user_id = :uid LIMIT 1");
            $stmtComp->execute(['uid' => $ownerUserId]);
            $companyId = $stmtComp->fetchColumn() ?: null;

            $stmt = $conn->prepare("
                INSERT INTO vendor_job_assignments (vendor_id, job_id, company_id, priority, status) 
                VALUES (:vendor_id, :job_id, :comp_id, :priority, 'Open')
                ON DUPLICATE KEY UPDATE priority = :priority
            ");
            $stmt->execute([
                'vendor_id' => $vendorId,
                'job_id' => $jobId,
                'comp_id' => $companyId,
                'priority' => $priority
            ]);

            echo json_encode(['success' => true, 'message' => 'Vendor mapped to job successfully!']);
            exit();
        }

        if ($action === 'rate') {
            $submissionId = (int)$_POST['submission_id'];
            $rating = (int)$_POST['rating']; // 1 to 5 star rating

            if (!$submissionId || $rating < 1 || $rating > 5) {
                echo json_encode(['success' => false, 'message' => 'Valid Rating is required.']);
                exit();
            }

            // Update rating in database
            // Note: Since vendor_submissions might not have a rating column out-of-the-box, we can add it, 
            // or save comments. Let's see if we should dynamically evolve the table to add rating or write to a comment field.
            // Let's run a safe dynamic alter to add rating column if not exists.
            try {
                $conn->exec("ALTER TABLE vendor_submissions ADD COLUMN rating INT DEFAULT 5 AFTER status");
            } catch (\Exception $e) {}

            $stmt = $conn->prepare("UPDATE vendor_submissions SET rating = :rating WHERE id = :id");
            $stmt->execute(['rating' => $rating, 'id' => $submissionId]);

            echo json_encode(['success' => true, 'message' => 'Submission rating saved successfully!']);
            exit();
        }

        if ($action === 'record_payout') {
            $vendorId = (int)$_POST['vendor_id'];
            $amount = (float)$_POST['amount'];
            $status = $_POST['status'] ?? 'Paid';

            if (!$vendorId || $amount <= 0) {
                echo json_encode(['success' => false, 'message' => 'Valid Vendor ID and Amount are required.']);
                exit();
            }

            // Create vendor_payments entry
            $stmt = $conn->prepare("
                INSERT INTO vendor_payments (vendor_id, amount, status, billing_date) 
                VALUES (:vendor, :amount, :status, NOW())
            ");
            $stmt->execute([
                'vendor' => $vendorId,
                'amount' => $amount,
                'status' => $status
            ]);

            echo json_encode(['success' => true, 'message' => 'Vendor payment recorded.']);
            exit();
        }
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
