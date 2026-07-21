<?php
/**
 * Rikso — Consultancy Recruiters API (full-featured, mirrors manager)
 * GET  /api/consultancy/recruiters.php              → List recruiters with workload stats
 * POST /api/consultancy/recruiters.php?action=add   → Create new recruiter account
 * POST /api/consultancy/recruiters.php?action=update_status  → Suspend / Activate
 * POST /api/consultancy/recruiters.php?action=reset_password → Reset password
 */

require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Resolve consultancy_id from session or POST
$consultancyId = (int)($_SESSION['consultancy_id'] ?? $_REQUEST['consultancy_id'] ?? 0);
if (!$consultancyId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Consultancy ID is required']);
    exit();
}

// ── GET: List recruiters with full workload stats ──────────────────────────────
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
            COALESCE(rp.base_salary, 0)      AS base_salary,
            COALESCE(rp.commission_rate, 0)  AS commission_rate,
            COALESCE(cr.role, 'Recruiter')   AS designation,
            (SELECT COUNT(*) FROM job_recruiters jr JOIN jobs j ON jr.job_id = j.id
                WHERE jr.user_id = u.id AND j.status = 'Active') AS active_jobs,
            (SELECT COUNT(*) FROM job_applications ja WHERE ja.recruiter_id = u.id) AS applications_managed,
            (SELECT COUNT(*) FROM interviews i JOIN job_applications ja ON i.application_id = ja.id
                WHERE ja.recruiter_id = u.id) AS interviews_conducted,
            (SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id
                WHERE ja.recruiter_id = u.id) AS offers_released,
            (SELECT COUNT(*) FROM offers o JOIN job_applications ja ON o.application_id = ja.id
                WHERE ja.recruiter_id = u.id AND o.status = 'accepted') AS placements,
            (SELECT COUNT(*) FROM interviews i JOIN job_applications ja ON i.application_id = ja.id
                WHERE ja.recruiter_id = u.id AND i.status = 'scheduled') AS interviews_pending
        FROM users u
        LEFT JOIN recruiter_profiles rp ON rp.user_id = u.id
        JOIN consultancy_team cr ON cr.user_id = u.id
        WHERE cr.consultancy_id = :cid AND u.role = 'recruiter'";

        $params = [':cid' => $consultancyId];
        if ($search) {
            $sql .= " AND (u.full_name LIKE :s OR u.email LIKE :s2)";
            $params[':s']  = "%$search%";
            $params[':s2'] = "%$search%";
        }
        $sql .= " ORDER BY u.full_name ASC";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Compute workload
        foreach ($rows as &$r) {
            $activeJobs = (int)$r['active_jobs'];
            if ($activeJobs === 0)      { $r['workload_label'] = 'Idle';       $r['workload_pct'] = 0; }
            elseif ($activeJobs <= 3)   { $r['workload_label'] = 'Normal';     $r['workload_pct'] = min(100, $activeJobs * 20); }
            elseif ($activeJobs <= 6)   { $r['workload_label'] = 'Busy';       $r['workload_pct'] = min(100, $activeJobs * 15); }
            else                        { $r['workload_label'] = 'Overloaded'; $r['workload_pct'] = 100; }

            $apps = (int)$r['applications_managed'];
            $placed = (int)$r['placements'];
            $r['success_rate'] = $apps > 0 ? round(($placed / $apps) * 100) : 0;
        }
        unset($r);

        echo json_encode(['success' => true, 'data' => $rows]);
    } catch (\Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

// ── POST: Add new recruiter ────────────────────────────────────────────────────
if ($method === 'POST' && $action === 'add') {
    $name     = trim($_POST['full_name']    ?? $_POST['name'] ?? '');
    $email    = trim($_POST['email']        ?? '');
    $mobile   = trim($_POST['mobile']       ?? '');
    $desig    = trim($_POST['designation']  ?? 'Recruiter');
    $dept     = trim($_POST['department']   ?? '');
    $exp      = (int)($_POST['experience']  ?? 0);
    $pw       = $_POST['password']          ?? '';
    $notes    = trim($_POST['notes']        ?? '');

    if (!$name || !$email)    { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Name and Email are required']); exit(); }
    if (strlen($pw) < 6)      { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Password must be at least 6 characters']); exit(); }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid email address']); exit(); }

    try {
        // Check duplicate
        $dup = $conn->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $dup->execute([':email' => $email]);
        if ($dup->fetchColumn()) {
            http_response_code(409);
            echo json_encode(['success'=>false,'message'=>'A user with this email already exists.']);
            exit();
        }

        $conn->beginTransaction();

        // Create user
        $hash = password_hash($pw, PASSWORD_BCRYPT);
        $ins = $conn->prepare("INSERT INTO users (full_name, email, phone, role, password_hash, recruiter_status, created_at)
                               VALUES (:name, :email, :phone, 'recruiter', :hash, 'active', NOW())");
        $ins->execute([':name'=>$name,':email'=>$email,':phone'=>$mobile,':hash'=>$hash]);
        $newUserId = (int)$conn->lastInsertId();

        // Recruiter profile
        $rp = $conn->prepare("INSERT INTO recruiter_profiles (user_id, designation, base_salary, commission_rate, notes)
                              VALUES (:uid, :desig, 0, 0, :notes)
                              ON DUPLICATE KEY UPDATE designation=VALUES(designation), notes=VALUES(notes)");
        $rp->execute([':uid'=>$newUserId,':desig'=>$desig,':notes'=>$notes]);

        // Link to consultancy_team
        $link = $conn->prepare("INSERT IGNORE INTO consultancy_team (consultancy_id, user_id, role, created_at)
                                VALUES (:cid, :uid, :desig, NOW())");
        $link->execute([':cid'=>$consultancyId,':uid'=>$newUserId,':desig'=>$desig]);

        $conn->commit();
        echo json_encode(['success'=>true,'message'=>"Recruiter '{$name}' created and added to agency team!",'user_id'=>$newUserId]);
    } catch (\Exception $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        http_response_code(500);
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit();
}

// ── POST: Update recruiter status ─────────────────────────────────────────────
if ($method === 'POST' && $action === 'update_status') {
    $uid    = (int)($_POST['user_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (!$uid || !in_array($status, ['active','suspended'])) {
        http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid parameters']); exit();
    }
    try {
        $stmt = $conn->prepare("UPDATE users SET recruiter_status = :s WHERE id = :id AND role = 'recruiter'");
        $stmt->execute([':s'=>$status,':id'=>$uid]);
        echo json_encode(['success'=>true,'message'=>"Recruiter ".($status==='active'?'activated':'suspended')." successfully."]);
    } catch(\Exception $e) { http_response_code(500); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
    exit();
}

// ── POST: Reset password ──────────────────────────────────────────────────────
if ($method === 'POST' && $action === 'reset_password') {
    $uid = (int)($_POST['user_id'] ?? 0);
    if (!$uid) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'User ID required']); exit(); }
    $tempPw = 'Rikso@' . rand(1000,9999);
    try {
        $stmt = $conn->prepare("UPDATE users SET password_hash = :h WHERE id = :id AND role = 'recruiter'");
        $stmt->execute([':h'=>password_hash($tempPw, PASSWORD_BCRYPT),':id'=>$uid]);
        echo json_encode(['success'=>true,'message'=>'Password reset successfully.','new_password'=>$tempPw]);
    } catch(\Exception $e) { http_response_code(500); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
    exit();
}

http_response_code(400);
echo json_encode(['success'=>false,'message'=>'Unknown action']);
