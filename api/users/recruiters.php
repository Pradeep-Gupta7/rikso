<?php
/**
 * Rikso REST API — Recruiters Management
 */

require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

// Ensure session is started and user is authorized (Super Admin or similar)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentRole = $_SESSION['role'] ?? '';
if ($currentRole !== 'super_admin' && $currentRole !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

// Self-migration: ensure phone column exists in users
try {
    $q = $conn->query("SHOW COLUMNS FROM `users` LIKE 'phone'");
    if (!$q->fetch()) {
        $conn->exec("ALTER TABLE `users` ADD COLUMN `phone` VARCHAR(50) DEFAULT NULL AFTER `email`");
    }
} catch (Exception $e) {
    // Ignore error if it's already there
}

// Self-migration: ensure recruiter_profiles table exists
try {
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `recruiter_profiles` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `user_id` INT NOT NULL UNIQUE,
          `manager_id` INT DEFAULT NULL,
          `base_salary` DECIMAL(10,2) DEFAULT 0.00,
          `commission_rate` DECIMAL(5,2) DEFAULT 0.00,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
          FOREIGN KEY (`manager_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
} catch (Exception $e) {
    // Ignore
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        // Fetch recruiters
        // Join with recruiter_profiles and users (as manager)
        $qRecruiters = $conn->query("
            SELECT u.id, u.full_name, u.email, u.phone, u.created_at, u.recruiter_status, 
                   rp.manager_id, m.full_name AS manager_name,
                   (
                       SELECT COUNT(*) 
                       FROM `job_applications` ja 
                       JOIN `job_recruiters` jr ON ja.job_id = jr.job_id 
                       WHERE jr.user_id = u.id
                   ) AS applications_count
            FROM `users` u
            LEFT JOIN `recruiter_profiles` rp ON u.id = rp.user_id
            LEFT JOIN `users` m ON rp.manager_id = m.id
            WHERE u.role = 'recruiter'
            ORDER BY u.id DESC
        ");
        $recruiters = $qRecruiters->fetchAll(PDO::FETCH_ASSOC);

        // Fetch managers
        $qManagers = $conn->query("
            SELECT id, full_name, email, role 
            FROM `users` 
            WHERE role IN ('admin', 'super_admin', 'sales_admin', 'finance_admin', 'delivery_admin', 'employer') 
            ORDER BY full_name ASC
        ");
        $managers = $qManagers->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'recruiters' => $recruiters,
            'managers' => $managers
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching recruiters: ' . $e->getMessage()]);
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
        $managerId = isset($_POST['manager_id']) && $_POST['manager_id'] !== '' ? (int)$_POST['manager_id'] : null;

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
                VALUES (:full_name, :email, :phone, :password_hash, 'recruiter')
            ");
            $stmtInsert->execute([
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'password_hash' => $hashed
            ]);
            $newUserId = $conn->lastInsertId();

            // Insert into recruiter_profiles
            $stmtProfile = $conn->prepare("
                INSERT INTO `recruiter_profiles` (`user_id`, `manager_id`)
                VALUES (:user_id, :manager_id)
            ");
            $stmtProfile->execute([
                'user_id' => $newUserId,
                'manager_id' => $managerId
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Recruiter added successfully!',
                'recruiter_id' => $newUserId
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error creating recruiter: ' . $e->getMessage()]);
        }
        exit();
    }

    if ($action === 'assign') {
        $recruiterIdsStr = trim($_POST['recruiter_ids'] ?? '');
        $managerId = isset($_POST['manager_id']) && $_POST['manager_id'] !== '' ? (int)$_POST['manager_id'] : null;

        if (empty($recruiterIdsStr)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Please select at least one recruiter.']);
            exit();
        }

        $recruiterIds = array_filter(array_map('intval', explode(',', $recruiterIdsStr)));

        if (empty($recruiterIds)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid recruiter list.']);
            exit();
        }

        try {
            $conn->beginTransaction();

            foreach ($recruiterIds as $rid) {
                // Check if profile exists
                $stmtCheck = $conn->prepare("SELECT id FROM `recruiter_profiles` WHERE `user_id` = :uid LIMIT 1");
                $stmtCheck->execute(['uid' => $rid]);
                $exists = $stmtCheck->fetch();

                if ($exists) {
                    $stmtUpdate = $conn->prepare("
                        UPDATE `recruiter_profiles` 
                        SET `manager_id` = :manager_id 
                        WHERE `user_id` = :uid
                    ");
                    $stmtUpdate->execute(['manager_id' => $managerId, 'uid' => $rid]);
                } else {
                    $stmtInsert = $conn->prepare("
                        INSERT INTO `recruiter_profiles` (`user_id`, `manager_id`) 
                        VALUES (:uid, :manager_id)
                    ");
                    $stmtInsert->execute(['uid' => $rid, 'manager_id' => $managerId]);
                }
            }

            $conn->commit();
            echo json_encode([
                'success' => true,
                'message' => 'Recruiter(s) assigned to manager successfully!'
            ]);
        } catch (Exception $e) {
            $conn->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error assigning manager: ' . $e->getMessage()]);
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
