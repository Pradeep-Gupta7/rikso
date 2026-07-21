<?php
/**
 * Rikso REST API — Centralized Candidate Management
 * GET/POST /api/candidates/index.php
 */
require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userId = $_SESSION['user_id'] ?? null;
$sessionRole = $_SESSION['role'] ?? null;

// Fallback: if session role is missing but user_id is present, look up role from DB
if ($userId && !$sessionRole) {
    $stmtRole = $conn->prepare("SELECT role FROM users WHERE id = :id LIMIT 1");
    $stmtRole->execute(['id' => $userId]);
    $dbRole = $stmtRole->fetchColumn();
    if ($dbRole) {
        $sessionRole = $dbRole;
        $_SESSION['role'] = $dbRole; // persist for subsequent requests
    }
}

if (!$userId || !$sessionRole) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit();
}

// 1. Resolve organization scope based on role
$companyId = null;
$consultancyId = null;
$vendorId = null;
$role = $sessionRole;

try {
    if ($role === 'employer') {
        // Check if consultancy owner first
        $stmt = $conn->prepare("SELECT id FROM consultancies WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $consId = $stmt->fetchColumn();
        if ($consId) {
            $consultancyId = (int)$consId;
            $role = 'consultancy_admin';
        } else {
            // Find company_id
            $stmt = $conn->prepare("SELECT id FROM companies WHERE user_id = :uid LIMIT 1");
            $stmt->execute(['uid' => $userId]);
            $compId = $stmt->fetchColumn();
            if ($compId) {
                $companyId = (int)$compId;
            }
        }
    } else if ($role === 'recruiter') {
        // Check if they belong to a consultancy
        $stmt = $conn->prepare("SELECT consultancy_id FROM consultancy_team WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $consId = $stmt->fetchColumn();
        if ($consId) {
            $consultancyId = (int)$consId;
            $role = 'consultancy_recruiter';
        } else {
            // Get manager's company_id
            $stmt = $conn->prepare("
                SELECT c.id 
                FROM companies c
                JOIN recruiter_profiles rp ON c.user_id = rp.manager_id
                WHERE rp.user_id = :uid LIMIT 1
            ");
            $stmt->execute(['uid' => $userId]);
            $compId = $stmt->fetchColumn();
            if ($compId) {
                $companyId = (int)$compId;
            }
        }
    } else if ($role === 'vendor') {
        $stmt = $conn->prepare("SELECT id FROM vendors WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $vId = $stmt->fetchColumn();
        if ($vId) {
            $vendorId = (int)$vId;
        }
    } else if (in_array($role, ['admin', 'super_admin', 'sales_admin', 'finance_admin', 'delivery_admin'])) {
        $role = 'super_admin';
    }

    $method = $_SERVER['REQUEST_METHOD'];

    // Helper: Verify if user has access to a specific candidate
    $checkAccess = function($candId) use ($conn, $role, $userId, $companyId, $consultancyId, $vendorId) {
        if ($role === 'super_admin') return true;

        $stmt = $conn->prepare("SELECT company_id, consultancy_id, assigned_recruiter_id FROM candidates WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $candId]);
        $cand = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$cand) return false;

        if ($role === 'employer' || $role === 'company_admin') {
            return (int)$cand['company_id'] === $companyId;
        }
        if ($role === 'recruiter') {
            if ((int)$cand['company_id'] !== $companyId) return false;
            // Recruiter can access candidate if assigned
            if ((int)$cand['assigned_recruiter_id'] === $userId) return true;
            // Or exists in assignments
            $stmt = $conn->prepare("SELECT 1 FROM candidate_assignments WHERE candidate_id = :cid AND recruiter_id = :rid LIMIT 1");
            $stmt->execute(['cid' => $candId, 'rid' => $userId]);
            return (bool)$stmt->fetchColumn();
        }
        if ($role === 'consultancy_admin') {
            return (int)$cand['consultancy_id'] === $consultancyId;
        }
        if ($role === 'consultancy_recruiter') {
            if ((int)$cand['consultancy_id'] !== $consultancyId) return false;
            if ((int)$cand['assigned_recruiter_id'] === $userId) return true;
            $stmt = $conn->prepare("SELECT 1 FROM candidate_assignments WHERE candidate_id = :cid AND recruiter_id = :rid LIMIT 1");
            $stmt->execute(['cid' => $candId, 'rid' => $userId]);
            return (bool)$stmt->fetchColumn();
        }
        if ($role === 'vendor') {
            // Vendor can access candidate if submitted by them in assignments
            $stmt = $conn->prepare("SELECT 1 FROM candidate_assignments WHERE candidate_id = :cid AND vendor_id = :vid LIMIT 1");
            $stmt->execute(['cid' => $candId, 'vid' => $vendorId]);
            return (bool)$stmt->fetchColumn();
        }
        return false;
    };

    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'list';

        if ($action === 'get') {
            $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
            if (!$id || !$checkAccess($id)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Candidate not found or access denied.']);
                exit();
            }

            // Fetch candidate
            $stmt = $conn->prepare("
                SELECT c.*, u.full_name, u.email, s.stage_name AS current_stage, rec.full_name AS recruiter_name
                FROM candidates c 
                JOIN users u ON c.user_id = u.id 
                LEFT JOIN ats_stages s ON c.ats_stage_id = s.id
                LEFT JOIN users rec ON c.assigned_recruiter_id = rec.id
                WHERE c.id = :id
            ");
            $stmt->execute(['id' => $id]);
            $cand = $stmt->fetch(PDO::FETCH_ASSOC);

            // Fetch Timeline
            $stmt = $conn->prepare("
                SELECT t.*, u.full_name AS author_name 
                FROM candidate_timeline t 
                LEFT JOIN users u ON t.user_id = u.id 
                WHERE t.candidate_id = :cid 
                ORDER BY t.created_at DESC
            ");
            $stmt->execute(['cid' => $id]);
            $timeline = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch Notes
            $stmt = $conn->prepare("
                SELECT n.*, u.full_name AS author_name 
                FROM candidate_notes n 
                JOIN users u ON n.user_id = u.id 
                WHERE n.candidate_id = :cid 
                ORDER BY n.created_at DESC
            ");
            $stmt->execute(['cid' => $id]);
            $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch Applications & history
            $stmt = $conn->prepare("
                SELECT ja.*, j.job_title, j.company_name, s.stage_name
                FROM job_applications ja
                JOIN jobs j ON ja.job_id = j.id
                LEFT JOIN ats_stages s ON ja.current_stage_id = s.id
                WHERE ja.candidate_id = :cid
                ORDER BY ja.created_at DESC
            ");
            $stmt->execute(['cid' => $id]);
            $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch Interviews
            $stmt = $conn->prepare("
                SELECT iv.*, j.job_title, u.full_name AS interviewer_name
                FROM interviews iv
                JOIN job_applications ja ON iv.application_id = ja.id
                JOIN jobs j ON ja.job_id = j.id
                LEFT JOIN users u ON iv.interviewer_id = u.id
                WHERE ja.candidate_id = :cid
                ORDER BY iv.interview_date DESC
            ");
            $stmt->execute(['cid' => $id]);
            $interviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch Offers
            $stmt = $conn->prepare("
                SELECT o.*, j.job_title
                FROM offers o
                JOIN job_applications ja ON o.application_id = ja.id
                JOIN jobs j ON ja.job_id = j.id
                WHERE ja.candidate_id = :cid
                ORDER BY o.created_at DESC
            ");
            $stmt->execute(['cid' => $id]);
            $offers = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch Placements
            $stmt = $conn->prepare("
                SELECT p.*, j.job_title
                FROM placements p
                JOIN job_applications ja ON p.application_id = ja.id
                JOIN jobs j ON ja.job_id = j.id
                WHERE ja.candidate_id = :cid
                ORDER BY p.created_at DESC
            ");
            $stmt->execute(['cid' => $id]);
            $placements = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'candidate' => $cand,
                'timeline' => $timeline,
                'notes' => $notes,
                'applications' => $apps,
                'interviews' => $interviews,
                'offers' => $offers,
                'placements' => $placements
            ]);
            exit();

        } else if ($action === 'analytics') {
            $whereClause = " WHERE 1=1";
            $params = [];
            
            if ($role === 'employer' || $role === 'company_admin') {
                $whereClause .= " AND c.company_id = :companyId";
                $params['companyId'] = $companyId;
            } else if ($role === 'recruiter') {
                $whereClause .= " AND c.company_id = :companyId AND (c.assigned_recruiter_id = :userId OR EXISTS(
                    SELECT 1 FROM candidate_assignments ca WHERE ca.candidate_id = c.id AND ca.recruiter_id = :userId2
                ))";
                $params['companyId'] = $companyId;
                $params['userId'] = $userId;
                $params['userId2'] = $userId;
            } else if ($role === 'consultancy_admin') {
                $whereClause .= " AND c.consultancy_id = :consultancyId";
                $params['consultancyId'] = $consultancyId;
            } else if ($role === 'consultancy_recruiter') {
                $whereClause .= " AND c.consultancy_id = :consultancyId AND (c.assigned_recruiter_id = :userId OR EXISTS(
                    SELECT 1 FROM candidate_assignments ca WHERE ca.candidate_id = c.id AND ca.recruiter_id = :userId2
                ))";
                $params['consultancyId'] = $consultancyId;
                $params['userId'] = $userId;
                $params['userId2'] = $userId;
            } else if ($role === 'vendor') {
                $whereClause .= " AND EXISTS(
                    SELECT 1 FROM candidate_assignments ca WHERE ca.candidate_id = c.id AND ca.vendor_id = :vendorId
                )";
                $params['vendorId'] = $vendorId;
            }

            // 1. Total count
            $stmt = $conn->prepare("SELECT COUNT(*) FROM candidates c" . $whereClause);
            $stmt->execute($params);
            $total = $stmt->fetchColumn();

            // 2. By status
            $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM candidates c" . $whereClause . " GROUP BY status");
            $stmt->execute($params);
            $byStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 3. By source
            $stmt = $conn->prepare("SELECT source, COUNT(*) as count FROM candidates c" . $whereClause . " GROUP BY source");
            $stmt->execute($params);
            $bySource = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 4. By stage
            $stmt = $conn->prepare("
                SELECT s.stage_name, COUNT(c.id) as count 
                FROM ats_stages s
                LEFT JOIN candidates c ON c.ats_stage_id = s.id " . str_replace("WHERE ", "AND ", $whereClause) . "
                GROUP BY s.id, s.stage_name
                ORDER BY s.sort_order ASC
            ");
            $stmt->execute($params);
            $byStage = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'total' => $total,
                'status' => $byStatus,
                'source' => $bySource,
                'stage' => $byStage
            ]);
            exit();

        } else {
            // Fetch List
            $search = $_GET['search'] ?? '';
            $skills = $_GET['skills'] ?? '';
            $status = $_GET['status'] ?? '';
            $source = $_GET['source'] ?? '';
            $fav    = isset($_GET['is_favorite']) ? (int)$_GET['is_favorite'] : null;

            $sql = "
                SELECT c.*, u.full_name, u.email, s.stage_name AS current_stage, rec.full_name AS recruiter_name
                FROM candidates c 
                JOIN users u ON c.user_id = u.id 
                LEFT JOIN ats_stages s ON c.ats_stage_id = s.id
                LEFT JOIN users rec ON c.assigned_recruiter_id = rec.id
                WHERE 1=1
            ";
            $params = [];

            // Scoping
            if ($role === 'employer' || $role === 'company_admin') {
                $sql .= " AND c.company_id = :companyId";
                $params['companyId'] = $companyId;
            } else if ($role === 'recruiter') {
                $sql .= " AND c.company_id = :companyId AND (c.assigned_recruiter_id = :userId OR EXISTS(
                    SELECT 1 FROM candidate_assignments ca WHERE ca.candidate_id = c.id AND ca.recruiter_id = :userId2
                ))";
                $params['companyId'] = $companyId;
                $params['userId'] = $userId;
                $params['userId2'] = $userId;
            } else if ($role === 'consultancy_admin') {
                $sql .= " AND c.consultancy_id = :consultancyId";
                $params['consultancyId'] = $consultancyId;
            } else if ($role === 'consultancy_recruiter') {
                $sql .= " AND c.consultancy_id = :consultancyId AND (c.assigned_recruiter_id = :userId OR EXISTS(
                    SELECT 1 FROM candidate_assignments ca WHERE ca.candidate_id = c.id AND ca.recruiter_id = :userId2
                ))";
                $params['consultancyId'] = $consultancyId;
                $params['userId'] = $userId;
                $params['userId2'] = $userId;
            } else if ($role === 'vendor') {
                $sql .= " AND EXISTS(
                    SELECT 1 FROM candidate_assignments ca WHERE ca.candidate_id = c.id AND ca.vendor_id = :vendorId
                )";
                $params['vendorId'] = $vendorId;
            }

            // Filters
            if ($search) {
                $sql .= " AND (u.full_name LIKE :search OR u.email LIKE :search OR c.phone LIKE :search OR c.tags LIKE :search OR c.location LIKE :search)";
                $params['search'] = '%' . $search . '%';
            }
            if ($skills) {
                $sql .= " AND c.skills LIKE :skills";
                $params['skills'] = '%' . $skills . '%';
            }
            if ($status) {
                $sql .= " AND c.status = :status";
                $params['status'] = $status;
            }
            if ($source) {
                $sql .= " AND c.source = :source";
                $params['source'] = $source;
            }
            if ($fav !== null) {
                $sql .= " AND c.is_favorite = :fav";
                $params['fav'] = $fav;
            }

            $sql .= " ORDER BY c.id DESC";

            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $cands = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch available recruiters for assign recruiter dropdown list
            $recruitersList = [];
            if ($role === 'super_admin') {
                $stmtRecs = $conn->query("SELECT id, full_name, email FROM users WHERE role = 'recruiter' ORDER BY full_name ASC");
                $recruitersList = $stmtRecs->fetchAll(PDO::FETCH_ASSOC);
            } else if ($companyId) {
                // Fetch recruiters belonging to the company
                $stmtRecs = $conn->prepare("
                    SELECT u.id, u.full_name, u.email 
                    FROM users u
                    JOIN recruiter_profiles rp ON u.id = rp.user_id
                    WHERE u.role = 'recruiter' AND (rp.manager_id = :mgrId OR rp.manager_id IN (
                        SELECT id FROM users WHERE role = 'employer' AND id IN (SELECT user_id FROM companies WHERE id = :compId)
                    ))
                    ORDER BY u.full_name ASC
                ");
                $stmtRecs->execute(['mgrId' => $userId, 'compId' => $companyId]);
                $recruitersList = $stmtRecs->fetchAll(PDO::FETCH_ASSOC);
            } else if ($consultancyId) {
                // Fetch recruiters belonging to the consultancy
                $stmtRecs = $conn->prepare("
                    SELECT u.id, u.full_name, u.email 
                    FROM users u
                    JOIN consultancy_team ct ON u.id = ct.user_id
                    WHERE ct.consultancy_id = :consId
                    ORDER BY u.full_name ASC
                ");
                $stmtRecs->execute(['consId' => $consultancyId]);
                $recruitersList = $stmtRecs->fetchAll(PDO::FETCH_ASSOC);
            }

            // Fetch ATS Stages for move stage dropdown list
            $stagesList = $conn->query("SELECT id, stage_name FROM ats_stages ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'data' => $cands,
                'recruiters' => $recruitersList,
                'stages' => $stagesList
            ]);
            exit();
        }
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            if ($role === 'vendor') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Vendors are not permitted to create new candidates.']);
                exit();
            }
            $name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $location = trim($_POST['location'] ?? '');
            $skills = trim($_POST['skills'] ?? '');
            $current_company = trim($_POST['current_company'] ?? '');
            $linkedin_url = trim($_POST['linkedin_url'] ?? '');
            $source = trim($_POST['source'] ?? 'Direct');
            $status = trim($_POST['status'] ?? 'active');
            $availability = trim($_POST['availability'] ?? '');
            $notice_period = trim($_POST['notice_period'] ?? '');
            $current_ctc = !empty($_POST['current_ctc']) ? (float)$_POST['current_ctc'] : null;
            $expected_ctc = !empty($_POST['expected_ctc']) ? (float)$_POST['expected_ctc'] : null;
            $tags = trim($_POST['tags'] ?? '');
            $candidate_notes = trim($_POST['candidate_notes'] ?? '');
            $assigned_recruiter_id = !empty($_POST['assigned_recruiter_id']) ? (int)$_POST['assigned_recruiter_id'] : null;

            if (empty($name) || empty($email)) {
                echo json_encode(['success' => false, 'message' => 'Full Name and Email are required.']);
                exit();
            }

            $conn->beginTransaction();

            // Create user account if not exists
            $stmtUserCheck = $conn->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $stmtUserCheck->execute(['email' => $email]);
            $candUserId = $stmtUserCheck->fetchColumn();

            if (!$candUserId) {
                $stmtInsertUser = $conn->prepare("
                    INSERT INTO users (full_name, email, password_hash, role) 
                    VALUES (:full_name, :email, :pass, 'candidate')
                ");
                $stmtInsertUser->execute([
                    'full_name' => $name,
                    'email' => $email,
                    'pass' => password_hash('CandidateRikso2026!', PASSWORD_BCRYPT)
                ]);
                $candUserId = $conn->lastInsertId();
            }

            // Determine scoping for candidate
            $targetCompanyId = $companyId;
            $targetConsultancyId = $consultancyId;

            // Super admin can choose company or consultancy (fallback to NULL if not sent)
            if ($role === 'super_admin') {
                $targetCompanyId = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : null;
                $targetConsultancyId = !empty($_POST['consultancy_id']) ? (int)$_POST['consultancy_id'] : null;
            }

            // Create candidate profile
            $stmtInsertProfile = $conn->prepare("
                INSERT INTO candidates (
                    user_id, phone, location, current_company, linkedin_url, source, status, 
                    company_id, consultancy_id, ats_stage_id, assigned_recruiter_id,
                    skills, availability, notice_period, current_ctc, expected_ctc, tags, candidate_notes
                ) VALUES (
                    :uid, :phone, :loc, :cur_comp, :link_url, :source, :status, 
                    :compId, :consId, :stageId, :recId,
                    :skills, :avail, :notice, :current_ctc, :expected_ctc, :tags, :notes
                )
                ON DUPLICATE KEY UPDATE 
                    phone = :phone, location = :loc, current_company = :cur_comp, linkedin_url = :link_url, 
                    source = :source, status = :status, company_id = :compId, consultancy_id = :consId, 
                    ats_stage_id = :stageId, assigned_recruiter_id = :recId, skills = :skills, 
                    availability = :avail, notice_period = :notice, current_ctc = :current_ctc, 
                    expected_ctc = :expected_ctc, tags = :tags, candidate_notes = :notes
            ");

            $stmtInsertProfile->execute([
                'uid' => $candUserId,
                'phone' => $phone,
                'loc' => $location,
                'cur_comp' => $current_company,
                'link_url' => $linkedin_url,
                'source' => $source,
                'status' => $status,
                'compId' => $targetCompanyId,
                'consId' => $targetConsultancyId,
                'stageId' => 1, // Default ATS Stage (Applied)
                'recId' => $assigned_recruiter_id,
                'skills' => $skills,
                'avail' => $availability,
                'notice' => $notice_period,
                'current_ctc' => $current_ctc,
                'expected_ctc' => $expected_ctc,
                'tags' => $tags,
                'notes' => $candidate_notes
            ]);

            // Get profile ID
            $stmtProfile = $conn->prepare("SELECT id FROM candidates WHERE user_id = :uid LIMIT 1");
            $stmtProfile->execute(['uid' => $candUserId]);
            $candId = $stmtProfile->fetchColumn();

            // Handle Resume upload
            $resumePath = null;
            if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../../uploads/resumes/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $ext = pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION);
                $fileName = 'resume_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['resume']['tmp_name'], $uploadDir . $fileName)) {
                    $resumePath = 'uploads/resumes/' . $fileName;
                    $stmtResume = $conn->prepare("UPDATE candidates SET resume_path = :path WHERE id = :id");
                    $stmtResume->execute(['path' => $resumePath, 'id' => $candId]);

                    // Add to documents table
                    $stmtDoc = $conn->prepare("
                        INSERT INTO candidate_documents (candidate_id, uploaded_by, doc_type, file_path, file_name, file_size) 
                        VALUES (:cid, :uid, 'resume', :path, :name, :size)
                    ");
                    $stmtDoc->execute([
                        'cid' => $candId,
                        'uid' => $userId,
                        'path' => $resumePath,
                        'name' => $_FILES['resume']['name'],
                        'size' => $_FILES['resume']['size']
                    ]);
                }
            }

            // Create assignments
            $stmtAssign = $conn->prepare("
                INSERT INTO candidate_assignments (candidate_id, recruiter_id, company_id, consultancy_id, vendor_id, assigned_by) 
                VALUES (:cid, :recId, :compId, :consId, :vendorId, :assignedBy)
                ON DUPLICATE KEY UPDATE recruiter_id = :recId, company_id = :compId, consultancy_id = :consId, vendor_id = :vendorId, assigned_by = :assignedBy
            ");
            $stmtAssign->execute([
                'cid' => $candId,
                'recId' => $assigned_recruiter_id,
                'compId' => $targetCompanyId,
                'consId' => $targetConsultancyId,
                'vendorId' => $vendorId,
                'assignedBy' => $userId
            ]);

            // Add note to candidate_notes if supplied
            if (!empty($candidate_notes)) {
                $stmtNote = $conn->prepare("
                    INSERT INTO candidate_notes (candidate_id, user_id, note_type, note_text) 
                    VALUES (:cid, :uid, 'general', :note)
                ");
                $stmtNote->execute([
                    'cid' => $candId,
                    'uid' => $userId,
                    'note' => $candidate_notes
                ]);
            }

            // Log created event to timeline
            $stmtTime = $conn->prepare("
                INSERT INTO candidate_timeline (candidate_id, user_id, event_type, event_label, event_data) 
                VALUES (:cid, :uid, 'created', 'Profile created in system', :data)
            ");
            $stmtTime->execute([
                'cid' => $candId,
                'uid' => $userId,
                'data' => json_encode(['source' => $source])
            ]);

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Candidate profile created successfully.', 'id' => $candId]);
            exit();

        } else if ($action === 'update') {
            if ($role === 'vendor') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Vendors are not permitted to edit candidate details.']);
                exit();
            }
            $candId = (int)($_POST['id'] ?? 0);
            if (!$candId || !$checkAccess($candId)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Candidate ID not found or access denied.']);
                exit();
            }

            $phone = trim($_POST['phone'] ?? '');
            $location = trim($_POST['location'] ?? '');
            $skills = trim($_POST['skills'] ?? '');
            $current_company = trim($_POST['current_company'] ?? '');
            $linkedin_url = trim($_POST['linkedin_url'] ?? '');
            $source = trim($_POST['source'] ?? 'Direct');
            $status = trim($_POST['status'] ?? 'active');
            $availability = trim($_POST['availability'] ?? '');
            $notice_period = trim($_POST['notice_period'] ?? '');
            $current_ctc = !empty($_POST['current_ctc']) ? (float)$_POST['current_ctc'] : null;
            $expected_ctc = !empty($_POST['expected_ctc']) ? (float)$_POST['expected_ctc'] : null;
            $tags = trim($_POST['tags'] ?? '');
            $candidate_notes = trim($_POST['candidate_notes'] ?? '');

            $conn->beginTransaction();

            $stmt = $conn->prepare("
                UPDATE candidates 
                SET phone = :phone, location = :loc, current_company = :cur_comp, linkedin_url = :link_url, 
                    source = :source, status = :status, skills = :skills, availability = :avail, 
                    notice_period = :notice, current_ctc = :current_ctc, expected_ctc = :expected_ctc, 
                    tags = :tags, candidate_notes = :notes
                WHERE id = :id
            ");
            $stmt->execute([
                'id' => $candId,
                'phone' => $phone,
                'loc' => $location,
                'cur_comp' => $current_company,
                'link_url' => $linkedin_url,
                'source' => $source,
                'status' => $status,
                'skills' => $skills,
                'avail' => $availability,
                'notice' => $notice_period,
                'current_ctc' => $current_ctc,
                'expected_ctc' => $expected_ctc,
                'tags' => $tags,
                'notes' => $candidate_notes
            ]);

            // Handle Resume upload
            if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../../uploads/resumes/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $ext = pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION);
                $fileName = 'resume_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['resume']['tmp_name'], $uploadDir . $fileName)) {
                    $resumePath = 'uploads/resumes/' . $fileName;
                    $stmtResume = $conn->prepare("UPDATE candidates SET resume_path = :path WHERE id = :id");
                    $stmtResume->execute(['path' => $resumePath, 'id' => $candId]);

                    // Add to documents table
                    $stmtDoc = $conn->prepare("
                        INSERT INTO candidate_documents (candidate_id, uploaded_by, doc_type, file_path, file_name, file_size) 
                        VALUES (:cid, :uid, 'resume', :path, :name, :size)
                    ");
                    $stmtDoc->execute([
                        'cid' => $candId,
                        'uid' => $userId,
                        'path' => $resumePath,
                        'name' => $_FILES['resume']['name'],
                        'size' => $_FILES['resume']['size']
                    ]);

                    // Log event
                    $stmtTime = $conn->prepare("
                        INSERT INTO candidate_timeline (candidate_id, user_id, event_type, event_label) 
                        VALUES (:cid, :uid, 'resume_uploaded', 'New resume uploaded')
                    ");
                    $stmtTime->execute(['cid' => $candId, 'uid' => $userId]);
                }
            }

            // Log updated event
            $stmtTime = $conn->prepare("
                INSERT INTO candidate_timeline (candidate_id, user_id, event_type, event_label) 
                VALUES (:cid, :uid, 'updated', 'Profile updated')
            ");
            $stmtTime->execute(['cid' => $candId, 'uid' => $userId]);

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Candidate updated successfully.']);
            exit();

        } else if ($action === 'delete') {
            // Delete requires super admin role
            if ($role !== 'super_admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Only Super Admins can delete candidates.']);
                exit();
            }

            $candId = (int)($_POST['id'] ?? 0);
            if (!$candId) {
                echo json_encode(['success' => false, 'message' => 'Candidate ID is required.']);
                exit();
            }

            $conn->beginTransaction();

            // Fetch user_id to clean up users table as well if needed
            $stmt = $conn->prepare("SELECT user_id FROM candidates WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $candId]);
            $candUserId = $stmt->fetchColumn();

            if ($candUserId) {
                $conn->prepare("DELETE FROM users WHERE id = :uid")->execute(['uid' => $candUserId]);
            } else {
                $conn->prepare("DELETE FROM candidates WHERE id = :id")->execute(['id' => $candId]);
            }

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Candidate deleted successfully.']);
            exit();

        } else if ($action === 'add_note') {
            $candId = (int)($_POST['candidate_id'] ?? 0);
            $noteText = trim($_POST['note_text'] ?? '');
            $noteType = trim($_POST['note_type'] ?? 'general');

            if (!$candId || !$checkAccess($candId)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Candidate access denied.']);
                exit();
            }
            if (empty($noteText)) {
                echo json_encode(['success' => false, 'message' => 'Note text cannot be empty.']);
                exit();
            }

            $conn->beginTransaction();

            $stmtNote = $conn->prepare("
                INSERT INTO candidate_notes (candidate_id, user_id, note_type, note_text) 
                VALUES (:cid, :uid, :type, :note)
            ");
            $stmtNote->execute([
                'cid' => $candId,
                'uid' => $userId,
                'type' => $noteType,
                'note' => $noteText
            ]);

            // Timeline log
            $stmtTime = $conn->prepare("
                INSERT INTO candidate_timeline (candidate_id, user_id, event_type, event_label) 
                VALUES (:cid, :uid, 'note_added', :label)
            ");
            $stmtTime->execute([
                'cid' => $candId,
                'uid' => $userId,
                'label' => 'Note added (' . ucfirst($noteType) . ')'
            ]);

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Note added successfully.']);
            exit();

        } else if ($action === 'assign_recruiter') {
            $candId = (int)($_POST['candidate_id'] ?? 0);
            $recId  = !empty($_POST['recruiter_id']) ? (int)$_POST['recruiter_id'] : null;

            if (!$candId || !$checkAccess($candId)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Candidate access denied.']);
                exit();
            }

            $conn->beginTransaction();

            // Update candidate
            $stmt = $conn->prepare("UPDATE candidates SET assigned_recruiter_id = :recId WHERE id = :id");
            $stmt->execute(['recId' => $recId, 'id' => $candId]);

            // Fetch name of recruiter
            $recName = 'Unassigned';
            if ($recId) {
                $stmtName = $conn->prepare("SELECT full_name FROM users WHERE id = :id LIMIT 1");
                $stmtName->execute(['id' => $recId]);
                $recName = $stmtName->fetchColumn() ?: 'Recruiter';

                // Insert/update assignment mapping
                $stmtAssign = $conn->prepare("
                    INSERT INTO candidate_assignments (candidate_id, recruiter_id, company_id, consultancy_id, assigned_by) 
                    VALUES (:cid, :recId, :compId, :consId, :assignedBy)
                    ON DUPLICATE KEY UPDATE recruiter_id = :recId, company_id = :compId, consultancy_id = :consId, assigned_by = :assignedBy
                ");
                $stmtAssign->execute([
                    'cid' => $candId,
                    'recId' => $recId,
                    'compId' => $companyId,
                    'consId' => $consultancyId,
                    'assignedBy' => $userId
                ]);
            } else {
                // Clear assignment mapping
                $conn->prepare("DELETE FROM candidate_assignments WHERE candidate_id = :cid AND recruiter_id IS NOT NULL")->execute(['cid' => $candId]);
            }

            // Timeline log
            $stmtTime = $conn->prepare("
                INSERT INTO candidate_timeline (candidate_id, user_id, event_type, event_label) 
                VALUES (:cid, :uid, 'assigned', :label)
            ");
            $stmtTime->execute([
                'cid' => $candId,
                'uid' => $userId,
                'label' => 'Recruiter assigned: ' . $recName
            ]);

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Recruiter assigned successfully.']);
            exit();

        } else if ($action === 'move_stage') {
            $candId  = (int)($_POST['candidate_id'] ?? 0);
            $stageId = (int)($_POST['stage_id'] ?? 0);

            if (!$candId || !$checkAccess($candId)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Candidate access denied.']);
                exit();
            }
            if (!$stageId) {
                echo json_encode(['success' => false, 'message' => 'Stage ID is required.']);
                exit();
            }

            $conn->beginTransaction();

            // Update candidate
            $stmt = $conn->prepare("UPDATE candidates SET ats_stage_id = :stageId WHERE id = :id");
            $stmt->execute(['stageId' => $stageId, 'id' => $candId]);

            // Fetch stage name
            $stmtStage = $conn->prepare("SELECT stage_name FROM ats_stages WHERE id = :id LIMIT 1");
            $stmtStage->execute(['id' => $stageId]);
            $stageName = $stmtStage->fetchColumn() ?: 'Pipeline Stage';

            // Timeline log
            $stmtTime = $conn->prepare("
                INSERT INTO candidate_timeline (candidate_id, user_id, event_type, event_label) 
                VALUES (:cid, :uid, 'stage_moved', :label)
            ");
            $stmtTime->execute([
                'cid' => $candId,
                'uid' => $userId,
                'label' => 'Moved to stage: ' . $stageName
            ]);

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'ATS pipeline stage updated successfully.']);
            exit();

        } else if ($action === 'toggle_favorite') {
            $candId = (int)($_POST['id'] ?? 0);
            $fav    = (int)($_POST['is_favorite'] ?? 0);

            if (!$candId || !$checkAccess($candId)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Candidate access denied.']);
                exit();
            }

            $stmt = $conn->prepare("UPDATE candidates SET is_favorite = :fav WHERE id = :id");
            $stmt->execute(['fav' => $fav, 'id' => $candId]);

            // Log event
            $stmtTime = $conn->prepare("
                INSERT INTO candidate_timeline (candidate_id, user_id, event_type, event_label) 
                VALUES (:cid, :uid, 'favorited', :label)
            ");
            $stmtTime->execute([
                'cid' => $candId,
                'uid' => $userId,
                'label' => $fav ? 'Marked as Favorite' : 'Removed from Favorites'
            ]);

            echo json_encode(['success' => true, 'message' => 'Favorite status updated successfully.']);
            exit();
        }
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server or database error: ' . $e->getMessage()]);
}
