<?php
/**
 * Rikso REST API — Consultancy Candidate Database
 * GET/POST /api/consultancy/candidates.php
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
    if ($method === 'GET') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

        if ($id) {
            // Fetch single candidate detail
            $stmt = $conn->prepare("
                SELECT c.*, u.full_name, u.email 
                FROM candidates c 
                JOIN users u ON c.user_id = u.id 
                WHERE c.id = :id
            ");
            $stmt->execute(['id' => $id]);
            $cand = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($cand) {
                echo json_encode(['success' => true, 'data' => $cand]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Candidate not found']);
            }
            exit();
        } else {
            // Fetch all candidates with optional filters
            $search = $_GET['search'] ?? '';
            $skills = $_GET['skills'] ?? '';
            $fav = isset($_GET['is_favorite']) ? (int)$_GET['is_favorite'] : null;

            $sql = "
                SELECT c.*, u.full_name, u.email 
                FROM candidates c 
                JOIN users u ON c.user_id = u.id 
                WHERE 1=1
            ";
            $params = [];
            if ($consultancyId) {
                $sql .= " AND c.consultancy_id = :consultancyId";
                $params['consultancyId'] = $consultancyId;
            }

            if ($search) {
                $sql .= " AND (u.full_name LIKE :search OR u.email LIKE :search OR c.tags LIKE :search)";
                $params['search'] = '%' . $search . '%';
            }

            if ($skills) {
                $sql .= " AND c.skills LIKE :skills";
                $params['skills'] = '%' . $skills . '%';
            }

            if ($fav !== null) {
                $sql .= " AND c.is_favorite = :fav";
                $params['fav'] = $fav;
            }

            $sql .= " ORDER BY c.id DESC";

            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $cands = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'data' => $cands]);
            exit();
        }
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $skills = trim($_POST['skills'] ?? '');
            $education = trim($_POST['education'] ?? '');
            $experience = trim($_POST['experience'] ?? '');
            $avail = trim($_POST['availability'] ?? '');
            $notice = trim($_POST['notice_period'] ?? '');
            $c_ctc = !empty($_POST['current_ctc']) ? (float)$_POST['current_ctc'] : null;
            $e_ctc = !empty($_POST['expected_ctc']) ? (float)$_POST['expected_ctc'] : null;
            $notes = trim($_POST['candidate_notes'] ?? '');
            $tags = trim($_POST['tags'] ?? '');

            if (empty($name) || empty($email)) {
                echo json_encode(['success' => false, 'message' => 'Candidate Name and Email are required.']);
                exit();
            }

            $conn->beginTransaction();

            // Create user account if not exists
            $stmtUserCheck = $conn->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $stmtUserCheck->execute(['email' => $email]);
            $userId = $stmtUserCheck->fetchColumn();

            if (!$userId) {
                $stmtInsertUser = $conn->prepare("
                    INSERT INTO users (full_name, email, password_hash, role) 
                    VALUES (:full_name, :email, :pass, 'candidate')
                ");
                $stmtInsertUser->execute([
                    'full_name' => $name,
                    'email' => $email,
                    'pass' => password_hash('CandidateRikso2026!', PASSWORD_BCRYPT)
                ]);
                $userId = $conn->lastInsertId();
            }

            // Create candidate profile
            $stmtInsertProfile = $conn->prepare("
                INSERT INTO candidates (
                    user_id, skills, education, experience, availability, notice_period, current_ctc, expected_ctc, candidate_notes, tags, consultancy_id
                ) VALUES (
                    :uid, :skills, :edu, :exp, :avail, :notice, :c_ctc, :e_ctc, :notes, :tags, :consultancyId
                )
                ON DUPLICATE KEY UPDATE 
                    skills = :skills, education = :edu, experience = :exp, availability = :avail, 
                    notice_period = :notice, current_ctc = :c_ctc, expected_ctc = :e_ctc, candidate_notes = :notes, tags = :tags, consultancy_id = :consultancyId
            ");
            $stmtInsertProfile->execute([
                'uid' => $userId,
                'skills' => $skills,
                'edu' => $education,
                'exp' => $experience,
                'avail' => $avail,
                'notice' => $notice,
                'c_ctc' => $c_ctc,
                'e_ctc' => $e_ctc,
                'notes' => $notes,
                'tags' => $tags,
                'consultancyId' => $consultancyId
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
                    $stmtResume = $conn->prepare("UPDATE candidates SET resume_path = :path WHERE user_id = :uid");
                    $stmtResume->execute(['path' => $resumePath, 'uid' => $userId]);
                }
            }

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Candidate profile created successfully.']);
            exit();
        }

        if ($action === 'update') {
            $candId = (int)($_POST['id'] ?? 0);
            if (!$candId) {
                echo json_encode(['success' => false, 'message' => 'Candidate ID is required.']);
                exit();
            }

            $skills = trim($_POST['skills'] ?? '');
            $education = trim($_POST['education'] ?? '');
            $experience = trim($_POST['experience'] ?? '');
            $avail = trim($_POST['availability'] ?? '');
            $notice = trim($_POST['notice_period'] ?? '');
            $c_ctc = !empty($_POST['current_ctc']) ? (float)$_POST['current_ctc'] : null;
            $e_ctc = !empty($_POST['expected_ctc']) ? (float)$_POST['expected_ctc'] : null;
            $notes = trim($_POST['candidate_notes'] ?? '');
            $tags = trim($_POST['tags'] ?? '');

            $stmt = $conn->prepare("
                UPDATE candidates 
                SET skills = :skills, education = :edu, experience = :exp, availability = :avail, 
                    notice_period = :notice, current_ctc = :c_ctc, expected_ctc = :e_ctc, candidate_notes = :notes, tags = :tags 
                WHERE id = :id
            ");
            $stmt->execute([
                'id' => $candId,
                'skills' => $skills,
                'edu' => $education,
                'exp' => $experience,
                'avail' => $avail,
                'notice' => $notice,
                'c_ctc' => $c_ctc,
                'e_ctc' => $e_ctc,
                'notes' => $notes,
                'tags' => $tags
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
                }
            }

            echo json_encode(['success' => true, 'message' => 'Candidate updated successfully.']);
            exit();
        }

        if ($action === 'toggle_favorite') {
            $candId = (int)($_POST['id'] ?? 0);
            $fav = (int)($_POST['is_favorite'] ?? 0);

            if (!$candId) {
                echo json_encode(['success' => false, 'message' => 'Candidate ID is required.']);
                exit();
            }

            $stmt = $conn->prepare("UPDATE candidates SET is_favorite = :fav WHERE id = :id");
            $stmt->execute(['fav' => $fav, 'id' => $candId]);

            echo json_encode(['success' => true, 'message' => 'Favorite status updated.']);
            exit();
        }
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
