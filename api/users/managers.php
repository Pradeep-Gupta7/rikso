<?php
/**
 * Rikso REST API — Account Managers Management
 */

require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

// Ensure session is started and user is authorized
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentRole = $_SESSION['role'] ?? '';
if ($currentRole !== 'super_admin' && $currentRole !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        // Fetch managers with counts of assigned companies and recruiters
        $qManagers = $conn->query("
            SELECT u.id, u.full_name, u.email, u.phone, u.role, u.created_at,
                   (
                       SELECT COUNT(*) 
                       FROM `companies` c 
                       WHERE c.assigned_manager_id = u.id
                   ) AS companies_count,
                   (
                       SELECT COUNT(*) 
                       FROM `recruiter_profiles` rp 
                       WHERE rp.manager_id = u.id
                   ) AS recruiters_count
            FROM `users` u
            WHERE u.role IN ('admin', 'super_admin', 'sales_admin', 'finance_admin', 'delivery_admin', 'employer')
            ORDER BY u.id DESC
        ");
        $managers = $qManagers->fetchAll(PDO::FETCH_ASSOC);

        // Fetch recruiters for the assign recruiter dropdown/list
        $qRecruiters = $conn->query("
            SELECT u.id, u.full_name, u.email, rp.manager_id 
            FROM `users` u
            LEFT JOIN `recruiter_profiles` rp ON u.id = rp.user_id
            WHERE u.role = 'recruiter' 
            ORDER BY u.full_name ASC
        ");
        $recruiters = $qRecruiters->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'managers' => $managers,
            'recruiters' => $recruiters
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching managers: ' . $e->getMessage()]);
    }
    exit();
}

if ($method === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $role     = trim($_POST['role'] ?? 'admin');

        $allowedRoles = ['admin', 'super_admin', 'sales_admin', 'finance_admin', 'delivery_admin', 'employer'];
        if (!in_array($role, $allowedRoles)) {
            $role = 'admin';
        }

        if (empty($fullName) || empty($email) || empty($password)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Name, email, and password are required.']);
            exit();
        }

        try {
            // Check if email already registered
            $stmt = $conn->prepare("SELECT id FROM `users` WHERE `email` = :email LIMIT 1");
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Email is already registered.']);
                exit();
            }

            // Insert into users
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmtInsert = $conn->prepare("
                INSERT INTO `users` (`full_name`, `email`, `phone`, `password_hash`, `role`)
                VALUES (:full_name, :email, :phone, :password_hash, :role)
            ");
            $stmtInsert->execute([
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'password_hash' => $hashed,
                'role' => $role
            ]);
            $newUserId = $conn->lastInsertId();

            echo json_encode([
                'success' => true,
                'message' => 'Manager added successfully!',
                'manager_id' => $newUserId
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error creating manager: ' . $e->getMessage()]);
        }
        exit();
    }

    if ($action === 'assign_recruiters') {
        $managerId = isset($_POST['manager_id']) ? (int)$_POST['manager_id'] : null;
        $recruiterIdsStr = trim($_POST['recruiter_ids'] ?? '');

        if (!$managerId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Manager ID is required.']);
            exit();
        }

        $recruiterIds = array_filter(array_map('intval', explode(',', $recruiterIdsStr)));

        try {
            $conn->beginTransaction();

            // Note: If recruiterIds is empty, it means we want to clear all recruiters for this manager.
            // But usually we just update the recruiter profiles for the selected ones.
            // Let's set manager_id to NULL for any recruiter currently assigned to this manager who is NOT in the new list,
            // and assign the new recruiters to this manager.
            
            // 1. Clear previous assignments
            $stmtClear = $conn->prepare("
                UPDATE `recruiter_profiles` 
                SET `manager_id` = NULL 
                WHERE `manager_id` = :mid
            ");
            $stmtClear->execute(['mid' => $managerId]);

            // 2. Set new assignments
            if (!empty($recruiterIds)) {
                foreach ($recruiterIds as $rid) {
                    $stmtCheck = $conn->prepare("SELECT id FROM `recruiter_profiles` WHERE `user_id` = :uid LIMIT 1");
                    $stmtCheck->execute(['uid' => $rid]);
                    $exists = $stmtCheck->fetch();

                    if ($exists) {
                        $stmtUpdate = $conn->prepare("
                            UPDATE `recruiter_profiles` 
                            SET `manager_id` = :mid 
                            WHERE `user_id` = :uid
                        ");
                        $stmtUpdate->execute(['mid' => $managerId, 'uid' => $rid]);
                    } else {
                        $stmtInsert = $conn->prepare("
                            INSERT INTO `recruiter_profiles` (`user_id`, `manager_id`) 
                            VALUES (:uid, :mid)
                        ");
                        $stmtInsert->execute(['uid' => $rid, 'mid' => $managerId]);
                    }
                }
            }

            $conn->commit();
            echo json_encode([
                'success' => true,
                'message' => 'Recruiters updated successfully for this manager!'
            ]);
        } catch (Exception $e) {
            $conn->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error assigning recruiters: ' . $e->getMessage()]);
        }
        exit();
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action parameter.']);
    exit();
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
exit();
