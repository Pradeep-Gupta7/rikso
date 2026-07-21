<?php
/**
 * Rikso — Manager Recruiters API
 * GET  /api/manager/recruiters.php         → List all recruiters with workload
 * POST /api/manager/recruiters.php?action= → add | update_status | reset_password | assign_job | transfer_job
 */

require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB offline']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ── GET: List recruiters ─────────────────────────────────────────────────────
if ($method === 'GET' && !$action) {
    try {
        $search = trim($_GET['search'] ?? '');
        $sql = "SELECT
            u.id,
            u.full_name,
            u.email,
            u.phone,
            u.recruiter_status,
            u.last_login,
            u.created_at,
            COALESCE(rp.base_salary, 0) AS base_salary,
            COALESCE(rp.commission_rate, 0) AS commission_rate,
            (SELECT COUNT(*) FROM job_recruiters jr JOIN jobs j ON jr.job_id = j.id WHERE jr.user_id = u.id AND j.status = 'Active') AS active_jobs,
            (SELECT COUNT(*) FROM job_applications ja WHERE ja.recruiter_id = u.id) AS applications_managed,
            (SELECT COUNT(*) FROM interviews i JOIN job_applications ja ON i.application_id = ja.id WHERE ja.recruiter_id = u.id) AS interviews_conducted,
            (SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id WHERE ja.recruiter_id = u.id) AS offers_released,
            (SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id WHERE ja.recruiter_id = u.id AND o.status = 'accepted') AS placements,
            (SELECT COUNT(*) FROM interviews i JOIN job_applications ja ON i.application_id = ja.id WHERE ja.recruiter_id = u.id AND i.status = 'scheduled') AS interviews_pending
        FROM users u
        LEFT JOIN recruiter_profiles rp ON rp.user_id = u.id
        WHERE u.role = 'recruiter'";

        $params = [];
        if ($search) {
            $sql .= " AND (u.full_name LIKE :s OR u.email LIKE :s2)";
            $params[':s']  = "%$search%";
            $params[':s2'] = "%$search%";
        }
        $sql .= " ORDER BY u.full_name ASC";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $recruiters = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Compute success rate and workload for each
        foreach ($recruiters as &$r) {
            $apps   = (int)$r['applications_managed'];
            $placed = (int)$r['placements'];
            $r['success_rate']  = $apps > 0 ? round(($placed / $apps) * 100, 1) : 0;
            $active = (int)$r['active_jobs'];
            $r['workload_pct']   = min(100, $active > 0 ? min(100, $active * 20) : 0);
            $r['workload_label'] = $active >= 5 ? 'Overloaded' : ($active == 0 ? 'Idle' : 'Normal');
        }

        echo json_encode(['success' => true, 'data' => $recruiters]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

// ── POST actions ─────────────────────────────────────────────────────────────
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // ── ADD a new recruiter ────────────────────────────────────────────────────
    if ($action === 'add') {
        $name        = trim($input['full_name'] ?? '');
        $email       = strtolower(trim($input['email'] ?? ''));
        $mobile      = trim($input['mobile'] ?? '');
        $designation = trim($input['designation'] ?? 'Recruiter');
        $password    = trim($input['password'] ?? '');

        if (!$name || !$email) {
            echo json_encode(['success' => false, 'message' => 'Name and email are required']);
            exit();
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email address']);
            exit();
        }
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
            exit();
        }

        try {
            // Check duplicate email
            $chk = $conn->prepare("SELECT id FROM users WHERE email = :e LIMIT 1");
            $chk->execute([':e' => $email]);
            if ($chk->fetchColumn()) {
                echo json_encode(['success' => false, 'message' => 'A user with this email already exists']);
                exit();
            }

            $hash = password_hash($password, PASSWORD_BCRYPT);

            // Insert user
            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, phone, password_hash, role, recruiter_status, created_at)
                 VALUES (:n, :e, :m, :h, 'recruiter', 'active', NOW())"
            );
            $stmt->execute([':n' => $name, ':e' => $email, ':m' => $mobile, ':h' => $hash]);
            $newUserId = (int)$conn->lastInsertId();

            // Create recruiter_profile row (only user_id is mandatory)
            try {
                $conn->prepare(
                    "INSERT IGNORE INTO recruiter_profiles (user_id, created_at) VALUES (:u, NOW())"
                )->execute([':u' => $newUserId]);
            } catch (Exception $ignored) { /* ok */ }

            // Link to manager's company via company_users (if table exists)
            try {
                $conn->prepare(
                    "INSERT IGNORE INTO company_users (company_id, user_id, role, created_at)
                     SELECT c.id, :u, 'recruiter', NOW()
                     FROM companies c
                     JOIN users mgr ON c.user_id = mgr.id
                     WHERE mgr.role IN ('employer','manager')
                     ORDER BY c.id ASC LIMIT 1"
                )->execute([':u' => $newUserId]);
            } catch (Exception $ignored) { /* company_users may not exist */ }

            echo json_encode([
                'success' => true,
                'message' => "Recruiter '{$name}' created successfully",
                'user_id' => $newUserId
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }

    // ── Update recruiter status (active/suspended) ─────────────────────────────
    if ($action === 'update_status') {
        $userId = (int)($input['user_id'] ?? 0);
        $status = in_array($input['status'] ?? '', ['active', 'suspended']) ? $input['status'] : null;
        if (!$userId || !$status) {
            echo json_encode(['success' => false, 'message' => 'Missing user_id or status']);
            exit();
        }
        try {
            $conn->prepare("UPDATE users SET recruiter_status = :s WHERE id = :id AND role = 'recruiter'")
                 ->execute([':s' => $status, ':id' => $userId]);
            echo json_encode(['success' => true, 'message' => "Recruiter $status successfully"]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }

    // ── Reset password ─────────────────────────────────────────────────────────
    if ($action === 'reset_password') {
        $userId = (int)($input['user_id'] ?? 0);
        $newPw  = $input['new_password'] ?? substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 10);
        if (!$userId) {
            echo json_encode(['success' => false, 'message' => 'Missing user_id']);
            exit();
        }
        try {
            $hash = password_hash($newPw, PASSWORD_BCRYPT);
            $conn->prepare("UPDATE users SET password_hash = :h WHERE id = :id")
                 ->execute([':h' => $hash, ':id' => $userId]);
            echo json_encode(['success' => true, 'message' => 'Password reset', 'new_password' => $newPw]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }

    // ── Assign job to recruiter ────────────────────────────────────────────────
    if ($action === 'assign_job') {
        $userId = (int)($input['user_id'] ?? 0);
        $jobId  = (int)($input['job_id'] ?? 0);
        if (!$userId || !$jobId) {
            echo json_encode(['success' => false, 'message' => 'Missing user_id or job_id']);
            exit();
        }
        try {
            $conn->prepare("INSERT IGNORE INTO job_recruiters (job_id, user_id, type) VALUES (:j, :u, 'primary')")
                 ->execute([':j' => $jobId, ':u' => $userId]);
            echo json_encode(['success' => true, 'message' => 'Job assigned']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }

    // ── Transfer job from one recruiter to another ────────────────────────────
    if ($action === 'transfer_job') {
        $fromId = (int)($input['from_user_id'] ?? 0);
        $toId   = (int)($input['to_user_id'] ?? 0);
        $jobId  = (int)($input['job_id'] ?? 0);
        if (!$fromId || !$toId || !$jobId) {
            echo json_encode(['success' => false, 'message' => 'Missing params']);
            exit();
        }
        try {
            $conn->prepare("UPDATE job_recruiters SET user_id = :to WHERE user_id = :from AND job_id = :j")
                 ->execute([':to' => $toId, ':from' => $fromId, ':j' => $jobId]);
            echo json_encode(['success' => true, 'message' => 'Job transferred']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method/action not allowed']);
