<?php
/**
 * Rikso REST API — Company Recruiters Management
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../repositories/CompanyRepository.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

try {
    $companyRepo = new CompanyRepository($conn);

    if ($method === 'GET') {
        $companyId = isset($_GET['company_id']) ? (int)$_GET['company_id'] : null;
        if (!$companyId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Company ID is required']);
            exit();
        }

        $recruiters = $companyRepo->getRecruiters($companyId);
        echo json_encode(['success' => true, 'data' => $recruiters]);
        exit();
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';
        $companyId = isset($_POST['company_id']) ? (int)$_POST['company_id'] : null;

        if (!$companyId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Company ID is required']);
            exit();
        }

        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $designation = trim($_POST['designation'] ?? 'Recruiter');

            if (empty($name) || empty($email)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Name and Email are required']);
                exit();
            }

            $companyRepo->addRecruiter($companyId, $name, $email, $mobile, $designation);
            echo json_encode(['success' => true, 'message' => 'Recruiter added to company team successfully!']);
            exit();
        }

        if ($action === 'remove') {
            $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : null;
            if (!$userId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'User ID is required']);
                exit();
            }

            $companyRepo->removeRecruiter($companyId, $userId);
            echo json_encode(['success' => true, 'message' => 'Recruiter link removed.']);
            exit();
        }

        if ($action === 'reset_password') {
            $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : null;
            if (!$userId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'User ID is required']);
                exit();
            }

            $stmt = $conn->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
            $hash = password_hash('WelcomeRiksoRecruiter2026!', PASSWORD_BCRYPT);
            $stmt->execute(['hash' => $hash, 'id' => $userId]);

            echo json_encode(['success' => true, 'message' => 'Password reset to default (WelcomeRiksoRecruiter2026!) successfully!']);
            exit();
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit();
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
