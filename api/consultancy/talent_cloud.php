<?php
/**
 * Rikso REST API — Consultancy Talent Cloud Integration
 * GET/POST /api/consultancy/talent_cloud.php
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
    // Fetch consultancy profile info
    $stmtC = $conn->prepare("SELECT * FROM consultancies WHERE id = :cid LIMIT 1");
    $stmtC->execute(['cid' => $consultancyId]);
    $consultancy = $stmtC->fetch(PDO::FETCH_ASSOC);

    if (!$consultancy) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Consultancy not found.']);
        exit();
    }

    if ($method === 'GET') {
        // Fetch unlocks list
        // Fetch candidates unlocked by this consultancy's owner user_id or associated company
        // Check if there is a company record associated with the consultancy user_id
        $stmtComp = $conn->prepare("SELECT id FROM companies WHERE user_id = :uid LIMIT 1");
        $stmtComp->execute(['uid' => $consultancy['user_id']]);
        $companyId = $stmtComp->fetchColumn() ?: 0;

        $stmtUnlocks = $conn->prepare("
            SELECT cu.*, u.full_name AS candidate_name, u.email, c.skills, c.resume_path
            FROM candidate_unlocks cu
            JOIN candidates c ON cu.candidate_id = c.id
            JOIN users u ON c.user_id = u.id
            WHERE cu.company_id = :comp_id
            ORDER BY cu.unlocked_at DESC
        ");
        $stmtUnlocks->execute(['comp_id' => $companyId]);
        $unlocks = $stmtUnlocks->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'credits' => [
                'credits' => (int)$consultancy['credits'],
                'resume_credits' => (int)$consultancy['resume_credits'],
                'job_credits' => (int)$consultancy['job_credits'],
                'unlock_credits' => (int)$consultancy['unlock_credits']
            ],
            'unlocks' => $unlocks
        ]);
        exit();
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'unlock') {
            $candidateId = (int)($_POST['candidate_id'] ?? 0);
            if (!$candidateId) {
                echo json_encode(['success' => false, 'message' => 'Candidate ID is required.']);
                exit();
            }

            // Check if already unlocked
            $stmtComp = $conn->prepare("SELECT id FROM companies WHERE user_id = :uid LIMIT 1");
            $stmtComp->execute(['uid' => $consultancy['user_id']]);
            $companyId = $stmtComp->fetchColumn();

            if (!$companyId) {
                // If no company record exists, create a default company profile for this consultancy to allow unlocks
                $stmtNewComp = $conn->prepare("INSERT INTO companies (user_id, company_name, industry) VALUES (:uid, :cname, 'Consultancy')");
                $stmtNewComp->execute([
                    'uid' => $consultancy['user_id'],
                    'cname' => $consultancy['name']
                ]);
                $companyId = $conn->lastInsertId();
            }

            $stmtCheck = $conn->prepare("SELECT COUNT(*) FROM candidate_unlocks WHERE company_id = :comp_id AND candidate_id = :cand_id");
            $stmtCheck->execute([
                'comp_id' => $companyId,
                'cand_id' => $candidateId
            ]);
            $alreadyUnlocked = $stmtCheck->fetchColumn() > 0;

            if ($alreadyUnlocked) {
                echo json_encode(['success' => true, 'message' => 'Candidate already unlocked.']);
                exit();
            }

            // Check credits
            $unlockCredits = (int)$consultancy['unlock_credits'];
            if ($unlockCredits <= 0) {
                echo json_encode(['success' => false, 'message' => 'Insufficient unlock credits. Please purchase more.']);
                exit();
            }

            $conn->beginTransaction();

            // Deduct credits
            $stmtDeduct = $conn->prepare("UPDATE consultancies SET unlock_credits = unlock_credits - 1 WHERE id = :id");
            $stmtDeduct->execute(['id' => $consultancyId]);

            // Log unlock
            $stmtLog = $conn->prepare("INSERT INTO candidate_unlocks (company_id, candidate_id) VALUES (:comp_id, :cand_id)");
            $stmtLog->execute([
                'comp_id' => $companyId,
                'cand_id' => $candidateId
            ]);

            // Log credit usage
            $stmtCreditUsage = $conn->prepare("INSERT INTO credit_usage (company_id, amount, description) VALUES (:comp_id, 1, :desc)");
            $stmtCreditUsage->execute([
                'comp_id' => $companyId,
                'desc' => 'Unlocked Candidate #' . $candidateId
            ]);

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Candidate unlocked successfully!']);
            exit();
        }
    }
} catch (\Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'API error: ' . $e->getMessage()]);
}
