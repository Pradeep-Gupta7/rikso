<?php
/**
 * Rikso REST API — Jobs Management API
 */

require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection offline']);
    exit();
}

// Basic Authentication / Session Retrieval
// In demo mode, if session is empty, we fall back to a mock default user role based on request parameter,
// but prioritize actual session values if present.
$userId = $_SESSION['user_id'] ?? null;
$userRole = $_SESSION['role'] ?? null;

// Demo / Fallback parameters if not logged in
if (!$userId) {
    $userId = isset($_REQUEST['session_user_id']) ? (int)$_REQUEST['session_user_id'] : 1; // Default to Superadmin / manager 1
    $userRole = isset($_REQUEST['session_role']) ? $_REQUEST['session_role'] : 'super_admin';
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Helpers to check access
function verifyJobAccess($jobId, $userId, $userRole, $conn) {
    if (in_array($userRole, ['admin', 'super_admin', 'sales_admin', 'delivery_admin', 'finance_admin'])) {
        return true;
    }
    
    // Fetch job details
    $stmt = $conn->prepare("SELECT employer_id FROM jobs WHERE id = :id");
    $stmt->execute(['id' => $jobId]);
    $job = $stmt->fetch();
    if (!$job) return false;

    if ($userRole === 'employer' && $job['employer_id'] == $userId) {
        return true;
    }

    if ($userRole === 'recruiter') {
        // Check if assigned as primary/secondary recruiter
        $stmtRec = $conn->prepare("SELECT COUNT(*) FROM job_recruiters WHERE job_id = :job_id AND user_id = :user_id");
        $stmtRec->execute(['job_id' => $jobId, 'user_id' => $userId]);
        if ($stmtRec->fetchColumn() > 0) return true;
        
        // Or if job employer_id matches the recruiter's company user_id
        $stmtComp = $conn->prepare("SELECT COUNT(*) FROM companies WHERE user_id = :employer_id AND (assigned_recruiter_id = :user_id OR assigned_manager_id = :user_id)");
        $stmtComp->execute(['employer_id' => $job['employer_id'], 'user_id' => $userId]);
        if ($stmtComp->fetchColumn() > 0) return true;
    }

    if ($userRole === 'vendor') {
        // Get vendor record id
        $stmtV = $conn->prepare("SELECT id FROM vendors WHERE user_id = :user_id");
        $stmtV->execute(['user_id' => $userId]);
        $vendorId = $stmtV->fetchColumn();
        
        if ($vendorId) {
            $stmtAssign = $conn->prepare("SELECT COUNT(*) FROM vendor_job_assignments WHERE job_id = :job_id AND vendor_id = :vendor_id");
            $stmtAssign->execute(['job_id' => $jobId, 'vendor_id' => $vendorId]);
            if ($stmtAssign->fetchColumn() > 0) return true;
        }
    }

    return false;
}

try {
    if ($method === 'GET') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

        if ($id) {
            // Retrieve single job detail
            if (!verifyJobAccess($id, $userId, $userRole, $conn)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access Denied to this Job']);
                exit();
            }

            $stmt = $conn->prepare("SELECT * FROM jobs WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $job = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$job) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Job not found']);
                exit();
            }

            // Fetch assigned recruiters
            $stmtRecs = $conn->prepare("
                SELECT jr.type, u.id, u.full_name, u.email 
                FROM job_recruiters jr
                JOIN users u ON jr.user_id = u.id
                WHERE jr.job_id = :job_id
            ");
            $stmtRecs->execute(['job_id' => $id]);
            $job['assigned_recruiters'] = $stmtRecs->fetchAll(PDO::FETCH_ASSOC);

            // Fetch assigned vendors
            $stmtVendors = $conn->prepare("
                SELECT vja.priority, vja.status AS assignment_status, vja.assigned_at, v.id AS vendor_id, v.agency_name, v.contact_person
                FROM vendor_job_assignments vja
                JOIN vendors v ON vja.vendor_id = v.id
                WHERE vja.job_id = :job_id
            ");
            $stmtVendors->execute(['job_id' => $id]);
            $job['assigned_vendors'] = $stmtVendors->fetchAll(PDO::FETCH_ASSOC);

            // Fetch stats (Submissions, Placements)
            $stmtStats = $conn->prepare("
                SELECT 
                    (SELECT COUNT(*) FROM job_applications WHERE job_id = :job_id) AS applications_count,
                    (SELECT COUNT(*) FROM job_applications ja JOIN offers o ON ja.id = o.application_id WHERE ja.job_id = :job_id AND o.status = 'accepted') AS placements_count
            ");
            $stmtStats->execute(['job_id' => $id]);
            $job['stats'] = $stmtStats->fetch(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'data' => $job]);
            exit();
        } else {
            // Retrieve list of jobs with filters
            $search = $_GET['search'] ?? '';
            $status = $_GET['status'] ?? '';
            $department = $_GET['department'] ?? '';
            
            $sql = "SELECT j.*, 
                    (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_id = j.id) AS applications_count,
                    (SELECT COUNT(*) FROM job_applications ja JOIN placements p ON ja.id = p.application_id WHERE ja.job_id = j.id) AS placements_count
                    FROM jobs j WHERE 1=1";
            $params = [];

            // Enforce security boundaries
            if (!in_array($userRole, ['admin', 'super_admin', 'sales_admin', 'delivery_admin', 'finance_admin'])) {
                if ($userRole === 'employer') {
                    $sql .= " AND j.employer_id = :sess_user_id";
                    $params['sess_user_id'] = $userId;
                } else if ($userRole === 'recruiter') {
                    $sql .= " AND (j.id IN (SELECT job_id FROM job_recruiters WHERE user_id = :sess_user_id_1) 
                              OR j.employer_id IN (SELECT user_id FROM companies WHERE assigned_recruiter_id = :sess_user_id_2 OR assigned_manager_id = :sess_user_id_3))";
                    $params['sess_user_id_1'] = $userId;
                    $params['sess_user_id_2'] = $userId;
                    $params['sess_user_id_3'] = $userId;
                } else if ($userRole === 'vendor') {
                    $sql .= " AND j.id IN (SELECT job_id FROM vendor_job_assignments vja JOIN vendors v ON vja.vendor_id = v.id WHERE v.user_id = :sess_user_id)";
                    $params['sess_user_id'] = $userId;
                } else {
                    // Other roles default to no visibility
                    $sql .= " AND 1=0";
                }
            }

            if ($search) {
                $sql .= " AND (j.job_title LIKE :search OR j.company_name LIKE :search OR j.department LIKE :search)";
                $params['search'] = '%' . $search . '%';
            }

            if ($status) {
                $sql .= " AND j.status = :status";
                $params['status'] = $status;
            }

            if ($department) {
                $sql .= " AND j.department = :department";
                $params['department'] = $department;
            }

            $sql .= " ORDER BY j.id DESC";

            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Hydrate primary/secondary recruiters list for each job
            foreach ($jobs as &$j) {
                $stmtRecs = $conn->prepare("
                    SELECT jr.type, u.full_name 
                    FROM job_recruiters jr
                    JOIN users u ON jr.user_id = u.id
                    WHERE jr.job_id = :job_id
                ");
                $stmtRecs->execute(['job_id' => $j['id']]);
                $j['recruiters'] = $stmtRecs->fetchAll(PDO::FETCH_ASSOC);
            }

            echo json_encode(['success' => true, 'data' => $jobs]);
            exit();
        }
    }

    if ($method === 'POST') {
        if ($action === 'create') {
            // Check create permissions
            if ($userRole === 'vendor') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Vendors cannot create jobs.']);
                exit();
            }

            $employerId = isset($_POST['employer_id']) ? (int)$_POST['employer_id'] : $userId;
            $jobTitle = trim($_POST['job_title'] ?? '');
            $department = trim($_POST['department'] ?? '');
            $companyName = trim($_POST['company_name'] ?? '');
            $jobDescription = trim($_POST['job_description'] ?? '');
            $responsibilities = trim($_POST['responsibilities'] ?? '');
            $requirements = trim($_POST['requirements'] ?? '');
            $skills = trim($_POST['skills'] ?? '');
            $minSalary = !empty($_POST['min_salary']) ? (int)$_POST['min_salary'] : null;
            $maxSalary = !empty($_POST['max_salary']) ? (int)$_POST['max_salary'] : null;
            $currency = trim($_POST['currency'] ?? 'INR');
            $workSetup = trim($_POST['work_setup'] ?? 'Onsite');
            $employmentType = trim($_POST['employment_type'] ?? 'Full Time');
            $openings = !empty($_POST['openings']) ? (int)$_POST['openings'] : 1;
            $status = trim($_POST['status'] ?? 'Active');
            
            if (empty($jobTitle) || empty($companyName)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Job Title and Company Name are required.']);
                exit();
            }

            $stmt = $conn->prepare("
                INSERT INTO `jobs` (
                    `employer_id`, `job_title`, `department`, `company_name`, `job_description`,
                    `min_salary`, `max_salary`, `skills`, `perks`, `job_locations`, `qualification`, `status`
                ) VALUES (
                    :employer_id, :job_title, :department, :company_name, :job_description,
                    :min_salary, :max_salary, :skills, :perks, :job_locations, :qualification, :status
                )
            ");
            
            $stmt->execute([
                'employer_id' => $employerId,
                'job_title' => $jobTitle,
                'department' => $department,
                'company_name' => $companyName,
                'job_description' => $jobDescription . "\n\nResponsibilities:\n" . $responsibilities . "\n\nRequirements:\n" . $requirements,
                'min_salary' => $minSalary,
                'max_salary' => $maxSalary,
                'skills' => $skills,
                'perks' => trim($_POST['perks'] ?? ''),
                'job_locations' => trim($_POST['job_locations'] ?? $workSetup),
                'qualification' => trim($_POST['qualification'] ?? $employmentType),
                'status' => $status
            ]);

            $newJobId = $conn->lastInsertId();

            // Set primary recruiter assignment if primary_recruiter_id is passed
            $primaryRecId = !empty($_POST['primary_recruiter_id']) ? (int)$_POST['primary_recruiter_id'] : null;
            if ($primaryRecId) {
                $stmtRec = $conn->prepare("INSERT INTO `job_recruiters` (job_id, user_id, type) VALUES (:job_id, :user_id, 'primary')");
                $stmtRec->execute(['job_id' => $newJobId, 'user_id' => $primaryRecId]);
            }

            echo json_encode(['success' => true, 'message' => 'Job created successfully!', 'job_id' => $newJobId]);
            exit();
        }

        if ($action === 'update') {
            $jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;
            if (!$jobId || !verifyJobAccess($jobId, $userId, $userRole, $conn)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access Denied / Invalid Job ID']);
                exit();
            }

            $jobTitle = trim($_POST['job_title'] ?? '');
            $department = trim($_POST['department'] ?? '');
            $companyName = trim($_POST['company_name'] ?? '');
            $jobDescription = trim($_POST['job_description'] ?? '');
            $minSalary = !empty($_POST['min_salary']) ? (int)$_POST['min_salary'] : null;
            $maxSalary = !empty($_POST['max_salary']) ? (int)$_POST['max_salary'] : null;
            $skills = trim($_POST['skills'] ?? '');
            $status = trim($_POST['status'] ?? '');

            $stmt = $conn->prepare("
                UPDATE `jobs` SET 
                    `job_title` = :job_title,
                    `department` = :department,
                    `company_name` = :company_name,
                    `job_description` = :job_description,
                    `min_salary` = :min_salary,
                    `max_salary` = :max_salary,
                    `skills` = :skills,
                    `status` = :status
                WHERE `id` = :id
            ");

            $stmt->execute([
                'id' => $jobId,
                'job_title' => $jobTitle,
                'department' => $department,
                'company_name' => $companyName,
                'job_description' => $jobDescription,
                'min_salary' => $minSalary,
                'max_salary' => $maxSalary,
                'skills' => $skills,
                'status' => $status
            ]);

            echo json_encode(['success' => true, 'message' => 'Job updated successfully!']);
            exit();
        }

        if ($action === 'delete') {
            $jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;
            if (!$jobId || !verifyJobAccess($jobId, $userId, $userRole, $conn)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access Denied / Invalid Job ID']);
                exit();
            }

            $stmt = $conn->prepare("DELETE FROM `jobs` WHERE `id` = :id");
            $stmt->execute(['id' => $jobId]);

            echo json_encode(['success' => true, 'message' => 'Job deleted successfully!']);
            exit();
        }

        if ($action === 'assign_recruiter') {
            $jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;
            $recruiterUserId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : null;
            $type = $_POST['type'] ?? 'secondary'; // primary or secondary
            $remove = isset($_POST['remove']) && ($_POST['remove'] === 'true' || $_POST['remove'] === '1');

            if (!$jobId || !$recruiterUserId || !verifyJobAccess($jobId, $userId, $userRole, $conn)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access Denied / Invalid Parameters']);
                exit();
            }

            if ($remove) {
                $stmt = $conn->prepare("DELETE FROM `job_recruiters` WHERE `job_id` = :job_id AND `user_id` = :user_id");
                $stmt->execute(['job_id' => $jobId, 'user_id' => $recruiterUserId]);
                echo json_encode(['success' => true, 'message' => 'Recruiter unassigned successfully!']);
            } else {
                if ($type === 'primary') {
                    // Update any existing primary recruiter to secondary first
                    $stmtReset = $conn->prepare("UPDATE `job_recruiters` SET `type` = 'secondary' WHERE `job_id` = :job_id AND `type` = 'primary'");
                    $stmtReset->execute(['job_id' => $jobId]);
                }
                
                $stmt = $conn->prepare("
                    INSERT INTO `job_recruiters` (job_id, user_id, type) 
                    VALUES (:job_id, :user_id, :type)
                    ON DUPLICATE KEY UPDATE type = :type
                ");
                $stmt->execute(['job_id' => $jobId, 'user_id' => $recruiterUserId, 'type' => $type]);
                echo json_encode(['success' => true, 'message' => 'Recruiter assigned successfully!']);
            }
            exit();
        }

        if ($action === 'assign_vendor') {
            $jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;
            $vendorId = isset($_POST['vendor_id']) ? (int)$_POST['vendor_id'] : null;
            $remove = isset($_POST['remove']) && ($_POST['remove'] === 'true' || $_POST['remove'] === '1');
            $priority = $_POST['priority'] ?? 'Medium';
            $status = $_POST['status'] ?? 'Open';

            if (!$jobId || !$vendorId || !verifyJobAccess($jobId, $userId, $userRole, $conn)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access Denied / Invalid Parameters']);
                exit();
            }

            if ($remove) {
                $stmt = $conn->prepare("DELETE FROM `vendor_job_assignments` WHERE `job_id` = :job_id AND `vendor_id` = :vendor_id");
                $stmt->execute(['job_id' => $jobId, 'vendor_id' => $vendorId]);
                echo json_encode(['success' => true, 'message' => 'Vendor unassigned successfully!']);
            } else {
                // Fetch company_id linked to the job
                $stmtJob = $conn->prepare("SELECT employer_id FROM jobs WHERE id = :id");
                $stmtJob->execute(['id' => $jobId]);
                $empId = $stmtJob->fetchColumn();

                $stmtComp = $conn->prepare("SELECT id FROM companies WHERE user_id = :user_id");
                $stmtComp->execute(['user_id' => $empId]);
                $compId = $stmtComp->fetchColumn() ?: null;

                $stmt = $conn->prepare("
                    INSERT INTO `vendor_job_assignments` (vendor_id, job_id, company_id, priority, status) 
                    VALUES (:vendor_id, :job_id, :company_id, :priority, :status)
                    ON DUPLICATE KEY UPDATE priority = :priority, status = :status
                ");
                $stmt->execute([
                    'vendor_id' => $vendorId,
                    'job_id' => $jobId,
                    'company_id' => $compId,
                    'priority' => $priority,
                    'status' => $status
                ]);
                echo json_encode(['success' => true, 'message' => 'Vendor assigned successfully!']);
            }
            exit();
        }
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action or request method']);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server Error: ' . $e->getMessage()]);
}
