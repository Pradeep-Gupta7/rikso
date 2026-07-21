<?php
/**
 * Rikso REST API — Applications Management API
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
$userId = $_SESSION['user_id'] ?? null;
$userRole = $_SESSION['role'] ?? null;

// Fallback/Demo settings if not logged in
if (!$userId) {
    $userId = isset($_REQUEST['session_user_id']) ? (int)$_REQUEST['session_user_id'] : 10;
    $userRole = isset($_REQUEST['session_role']) ? $_REQUEST['session_role'] : 'super_admin';
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Helper to log audit trails
function logAppAudit($conn, $userId, $action, $table, $recordId, $oldVals = null, $newVals = null) {
    try {
        $stmt = $conn->prepare("
            INSERT INTO `audit_logs` (user_id, action, table_name, record_id, old_values, new_values)
            VALUES (:user_id, :action, :table, :record_id, :old_vals, :new_vals)
        ");
        $stmt->execute([
            'user_id'   => $userId,
            'action'    => $action,
            'table'     => $table,
            'record_id' => $recordId,
            'old_vals'  => $oldVals ? json_encode($oldVals) : null,
            'new_vals'  => $newVals ? json_encode($newVals) : null
        ]);
    } catch (\Exception $e) {
        error_log("Failed to log app audit trail: " . $e->getMessage());
    }
}

// Helper to create notifications
function createNotification($conn, $userId, $title, $message, $type = 'in_app') {
    try {
        $stmt = $conn->prepare("
            INSERT INTO `notifications` (user_id, title, message, type, is_read)
            VALUES (:user_id, :title, :message, :type, 0)
        ");
        $stmt->execute([
            'user_id' => $userId,
            'title'   => $title,
            'message' => $message,
            'type'    => $type
        ]);
    } catch (\Exception $e) {
        error_log("Failed to insert notification: " . $e->getMessage());
    }
}

// Access Verification Helper
function verifyApplicationAccess($appId, $userId, $userRole, $conn) {
    if (in_array($userRole, ['admin', 'super_admin', 'sales_admin', 'delivery_admin', 'finance_admin'])) {
        return true;
    }

    $stmt = $conn->prepare("
        SELECT ja.*, j.employer_id 
        FROM job_applications ja
        JOIN jobs j ON ja.job_id = j.id
        WHERE ja.id = :id
    ");
    $stmt->execute(['id' => $appId]);
    $app = $stmt->fetch();
    if (!$app) return false;

    if ($userRole === 'employer' && $app['employer_id'] == $userId) {
        return true;
    }

    if ($userRole === 'recruiter') {
        $stmtRec = $conn->prepare("SELECT COUNT(*) FROM job_recruiters WHERE job_id = :job_id AND user_id = :user_id");
        $stmtRec->execute(['job_id' => $app['job_id'], 'user_id' => $userId]);
        if ($stmtRec->fetchColumn() > 0) return true;
    }

    return false;
}

try {
    if ($method === 'GET') {
        // 1. DASHBOARD OVERALL METRICS
        if ($action === 'dashboard_metrics') {
            // Live queries for KPI counts
            $totalApps = (int)$conn->query("SELECT COUNT(*) FROM job_applications WHERE is_archived = 0")->fetchColumn();
            $appsToday = (int)$conn->query("SELECT COUNT(*) FROM job_applications WHERE DATE(created_at) = CURDATE()")->fetchColumn();
            $appsWeek  = (int)$conn->query("SELECT COUNT(*) FROM job_applications WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
            $appsMonth = (int)$conn->query("SELECT COUNT(*) FROM job_applications WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
            
            $underReview = (int)$conn->query("SELECT COUNT(*) FROM job_applications WHERE status = 'screening'")->fetchColumn();
            $shortlisted = (int)$conn->query("SELECT COUNT(*) FROM job_applications WHERE current_stage_id = 3")->fetchColumn();
            
            $intScheduled = (int)$conn->query("SELECT COUNT(*) FROM interviews WHERE status = 'scheduled'")->fetchColumn();
            $intCompleted = (int)$conn->query("SELECT COUNT(*) FROM interviews WHERE status = 'completed'")->fetchColumn();
            
            $offersReleased = (int)$conn->query("SELECT COUNT(*) FROM offers WHERE status = 'sent'")->fetchColumn();
            $offersAccepted = (int)$conn->query("SELECT COUNT(*) FROM offers WHERE status = 'accepted'")->fetchColumn();
            $offersRejected = (int)$conn->query("SELECT COUNT(*) FROM offers WHERE status = 'declined'")->fetchColumn();
            
            $placements = (int)$conn->query("SELECT COUNT(*) FROM placements WHERE candidate_status = 'Joined'")->fetchColumn();
            $rejected   = (int)$conn->query("SELECT COUNT(*) FROM job_applications WHERE status = 'rejected'")->fetchColumn();
            $withdrawn  = (int)$conn->query("SELECT COUNT(*) FROM job_applications WHERE status = 'withdrawn'")->fetchColumn();
            
            // Duplicate Candidate Detection
            $duplicates = (int)$conn->query("
                SELECT COUNT(c.id) - COUNT(DISTINCT u.email) 
                FROM candidates c 
                JOIN users u ON c.user_id = u.id
            ")->fetchColumn();
            if ($duplicates < 0) $duplicates = 0;

            // Performance calculations
            // Avg Time To Hire (Difference between application created_at and placement joining_date)
            $avgTimeHireQuery = $conn->query("
                SELECT AVG(DATEDIFF(p.joining_date, ja.created_at)) 
                FROM placements p
                JOIN job_applications ja ON p.application_id = ja.id
            ")->fetchColumn();
            $avgTimeHire = $avgTimeHireQuery ? round((float)$avgTimeHireQuery, 1) : 0;

            // Offer Acceptance Rate (%)
            $totalOffersCount = (int)$conn->query("SELECT COUNT(*) FROM offers")->fetchColumn();
            $acceptedOffersCount = (int)$conn->query("SELECT COUNT(*) FROM offers WHERE status = 'accepted'")->fetchColumn();
            $offerAcceptance = $totalOffersCount > 0 ? round(($acceptedOffersCount / $totalOffersCount) * 100, 1) : 0;

            // Join Ratio (%) (Placed/Hired relative to accepted offers)
            $joinRatio = $acceptedOffersCount > 0 ? round(($placements / $acceptedOffersCount) * 100, 1) : 0;
            
            // SLA Violations (e.g. applications in screening stage older than 7 days)
            $slaViolations = (int)$conn->query("
                SELECT COUNT(*) FROM job_applications 
                WHERE status = 'screening' AND updated_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
            ")->fetchColumn();

            echo json_encode([
                'success' => true,
                'kpis' => [
                    'total_applications'      => $totalApps,
                    'applications_today'       => $appsToday,
                    'applications_this_week'   => $appsWeek,
                    'applications_this_month'  => $appsMonth,
                    'under_review'            => $underReview,
                    'shortlisted'             => $shortlisted,
                    'interviews_scheduled'    => $intScheduled,
                    'interviews_completed'    => $intCompleted,
                    'offers_released'         => $offersReleased,
                    'offers_accepted'         => $offersAccepted,
                    'offers_rejected'         => $offersRejected,
                    'placements'              => $placements,
                    'rejected_candidates'     => $rejected,
                    'withdrawn_applications'  => $withdrawn,
                    'duplicate_applications'  => $duplicates,
                    'average_time_to_hire'    => $avgTimeHire,
                    'offer_acceptance_rate'   => $offerAcceptance,
                    'join_ratio'              => $joinRatio,
                    'sla_violations'          => $slaViolations
                ]
            ]);
            exit();
        }

        // 2. REAL-TIME OVERVIEW WIDGETS
        if ($action === 'realtime_widgets') {
            // Recent Applications (Limit 5)
            $recentApps = $conn->query("
                SELECT ja.id, u.full_name AS candidate_name, j.job_title, j.company_name, ja.created_at, ja.status
                FROM job_applications ja
                JOIN jobs j ON ja.job_id = j.id
                JOIN candidates c ON ja.candidate_id = c.id
                JOIN users u ON c.user_id = u.id
                ORDER BY ja.created_at DESC LIMIT 5
            ")->fetchAll(PDO::FETCH_ASSOC);

            // Recent Status Changes
            $recentChanges = $conn->query("
                SELECT ash.id, ash.notes, ash.created_at, s.stage_name, u.full_name AS updated_by_name, uc.full_name AS candidate_name
                FROM application_stage_history ash
                JOIN ats_stages s ON ash.stage_id = s.id
                LEFT JOIN users u ON ash.updated_by = u.id
                JOIN job_applications ja ON ash.application_id = ja.id
                JOIN candidates c ON ja.candidate_id = c.id
                JOIN users uc ON c.user_id = uc.id
                ORDER BY ash.created_at DESC LIMIT 5
            ")->fetchAll(PDO::FETCH_ASSOC);

            // Today's Interviews
            $todayInterviews = $conn->query("
                SELECT i.id, i.interview_date, i.type, i.status, uc.full_name AS candidate_name, j.job_title
                FROM interviews i
                JOIN job_applications ja ON i.application_id = ja.id
                JOIN jobs j ON ja.job_id = j.id
                JOIN candidates c ON ja.candidate_id = c.id
                JOIN users uc ON c.user_id = uc.id
                WHERE DATE(i.interview_date) = CURDATE()
                ORDER BY i.interview_date ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

            // Today's Joining
            $todayJoinings = $conn->query("
                SELECT p.id, p.joining_date, uc.full_name AS candidate_name, j.job_title, j.company_name
                FROM placements p
                JOIN job_applications ja ON p.application_id = ja.id
                JOIN jobs j ON ja.job_id = j.id
                JOIN candidates c ON ja.candidate_id = c.id
                JOIN users uc ON c.user_id = uc.id
                WHERE DATE(p.joining_date) = CURDATE()
            ")->fetchAll(PDO::FETCH_ASSOC);

            // Recruiters With Highest Applications
            $topRecruiters = $conn->query("
                SELECT u.full_name, COUNT(ja.id) as count
                FROM job_recruiters jr
                JOIN users u ON jr.user_id = u.id
                JOIN job_applications ja ON jr.job_id = ja.job_id
                GROUP BY jr.user_id
                ORDER BY count DESC LIMIT 5
            ")->fetchAll(PDO::FETCH_ASSOC);

            // Companies Hiring Most
            $topCompanies = $conn->query("
                SELECT company_name, COUNT(id) as count
                FROM jobs
                GROUP BY company_name
                ORDER BY count DESC LIMIT 5
            ")->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'recent_applications' => $recentApps,
                'status_changes'      => $recentChanges,
                'today_interviews'    => $todayInterviews,
                'today_joinings'      => $todayJoinings,
                'top_recruiters'      => $topRecruiters,
                'top_companies'       => $topCompanies
            ]);
            exit();
        }

        // 3. RETRIEVE SINGLE APPLICATION
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        if ($id) {
            if (!verifyApplicationAccess($id, $userId, $userRole, $conn)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access Denied to this Application']);
                exit();
            }

            $stmt = $conn->prepare("
                SELECT ja.*, 
                       j.job_title, j.company_name, j.department, j.job_locations,
                       u.full_name AS candidate_name, u.email AS candidate_email,
                       c.skills, c.education, c.experience
                FROM job_applications ja
                JOIN jobs j ON ja.job_id = j.id
                JOIN candidates c ON ja.candidate_id = c.id
                JOIN users u ON c.user_id = u.id
                WHERE ja.id = :id
            ");
            $stmt->execute(['id' => $id]);
            $app = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$app) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Application not found']);
                exit();
            }

            // Timeline / Stage History
            $stmtTimeline = $conn->prepare("
                SELECT ash.*, s.stage_name, u.full_name AS updated_by_name
                FROM application_stage_history ash
                JOIN ats_stages s ON ash.stage_id = s.id
                LEFT JOIN users u ON ash.updated_by = u.id
                WHERE ash.application_id = :app_id
                ORDER BY ash.created_at DESC
            ");
            $stmtTimeline->execute(['app_id' => $id]);
            $app['timeline'] = $stmtTimeline->fetchAll(PDO::FETCH_ASSOC);

            // Interviews
            $stmtInterviews = $conn->prepare("
                SELECT i.*, u.full_name AS interviewer_name
                FROM interviews i
                LEFT JOIN users u ON i.interviewer_id = u.id
                WHERE i.application_id = :app_id
                ORDER BY i.interview_date DESC
            ");
            $stmtInterviews->execute(['app_id' => $id]);
            $app['interviews'] = $stmtInterviews->fetchAll(PDO::FETCH_ASSOC);

            // Offer details
            $stmtOffer = $conn->prepare("SELECT * FROM offers WHERE application_id = :app_id");
            $stmtOffer->execute(['app_id' => $id]);
            $app['offer'] = $stmtOffer->fetch(PDO::FETCH_ASSOC) ?: null;

            // Placement details
            $stmtPlacement = $conn->prepare("SELECT * FROM placements WHERE application_id = :app_id");
            $stmtPlacement->execute(['app_id' => $id]);
            $app['placement'] = $stmtPlacement->fetch(PDO::FETCH_ASSOC) ?: null;

            echo json_encode(['success' => true, 'data' => $app]);
            exit();
        }

        // 4. RETRIEVE FILTERED APPLICATIONS LIST
        $search = $_GET['search'] ?? '';
        $stageId = isset($_GET['stage_id']) ? (int)$_GET['stage_id'] : null;
        $status = $_GET['status'] ?? '';
        $priority = $_GET['priority'] ?? '';
        $source = $_GET['source'] ?? '';
        $company = $_GET['company'] ?? '';
        $isArchived = isset($_GET['is_archived']) ? (int)$_GET['is_archived'] : 0;

        $sql = "
            SELECT ja.*, 
                   j.job_title, j.company_name, j.department, j.employer_id,
                   u.full_name AS candidate_name, u.email AS candidate_email,
                   s.stage_name AS current_stage_name
            FROM job_applications ja
            JOIN jobs j ON ja.job_id = j.id
            JOIN candidates c ON ja.candidate_id = c.id
            JOIN users u ON c.user_id = u.id
            LEFT JOIN ats_stages s ON ja.current_stage_id = s.id
            WHERE ja.is_archived = :is_archived
        ";
        $params = ['is_archived' => $isArchived];

        // Access scoping rules
        if (!in_array($userRole, ['admin', 'super_admin', 'sales_admin', 'delivery_admin', 'finance_admin'])) {
            if ($userRole === 'employer') {
                $sql .= " AND j.employer_id = :sess_user_id";
                $params['sess_user_id'] = $userId;
            } else {
                $sql .= " AND 1=0"; // Restricted
            }
        }

        if ($search) {
            $sql .= " AND (u.full_name LIKE :search OR j.job_title LIKE :search OR j.company_name LIKE :search OR ja.id = :search_id)";
            $params['search'] = '%' . $search . '%';
            $params['search_id'] = (int)$search;
        }
        if ($stageId) {
            $sql .= " AND ja.current_stage_id = :stage_id";
            $params['stage_id'] = $stageId;
        }
        if ($status) {
            $sql .= " AND ja.status = :status";
            $params['status'] = $status;
        }
        if ($priority) {
            $sql .= " AND ja.priority = :priority";
            $params['priority'] = $priority;
        }
        if ($source) {
            $sql .= " AND ja.source = :source";
            $params['source'] = $source;
        }
        if ($company) {
            $sql .= " AND j.company_name = :company";
            $params['company'] = $company;
        }

        $sql .= " ORDER BY ja.updated_at DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'data' => $apps]);
        exit();
    }

    if ($method === 'POST') {
        // 5. BULK ACTION WORKFLOWS
        if ($action === 'bulk_update') {
            $appIds = $_POST['application_ids'] ?? [];
            $bulkAction = $_POST['bulk_action'] ?? '';
            $stageId = isset($_POST['stage_id']) ? (int)$_POST['stage_id'] : null;
            $priority = $_POST['priority'] ?? '';

            if (empty($appIds) || !$bulkAction) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Missing parameter inputs']);
                exit();
            }

            $conn->beginTransaction();
            $updatedCount = 0;

            foreach ($appIds as $appId) {
                $appId = (int)$appId;
                if (!verifyApplicationAccess($appId, $userId, $userRole, $conn)) continue;

                if ($bulkAction === 'change_stage' && $stageId) {
                    // Update stage
                    $stmt = $conn->prepare("UPDATE job_applications SET current_stage_id = :stage_id, updated_at = NOW() WHERE id = :id");
                    $stmt->execute(['stage_id' => $stageId, 'id' => $appId]);
                    
                    // Insert into history
                    $stmtHist = $conn->prepare("INSERT INTO application_stage_history (application_id, stage_id, notes, updated_by) VALUES (:app_id, :stage_id, 'Bulk stage transition applied', :updated_by)");
                    $stmtHist->execute(['app_id' => $appId, 'stage_id' => $stageId, 'updated_by' => $userId]);

                    logAppAudit($conn, $userId, 'BULK_STAGE_UPDATE', 'job_applications', $appId, null, ['stage_id' => $stageId]);
                    $updatedCount++;
                } 
                elseif ($bulkAction === 'archive') {
                    $stmt = $conn->prepare("UPDATE job_applications SET is_archived = 1, updated_at = NOW() WHERE id = :id");
                    $stmt->execute(['id' => $appId]);
                    logAppAudit($conn, $userId, 'BULK_ARCHIVE', 'job_applications', $appId, null, ['is_archived' => 1]);
                    $updatedCount++;
                } 
                elseif ($bulkAction === 'change_priority' && $priority) {
                    $stmt = $conn->prepare("UPDATE job_applications SET priority = :priority, updated_at = NOW() WHERE id = :id");
                    $stmt->execute(['priority' => $priority, 'id' => $appId]);
                    logAppAudit($conn, $userId, 'BULK_PRIORITY_UPDATE', 'job_applications', $appId, null, ['priority' => $priority]);
                    $updatedCount++;
                }
            }

            $conn->commit();
            echo json_encode(['success' => true, 'message' => "Successfully updated {$updatedCount} applications."]);
            exit();
        }

        // 6. SINGLE STAGE UPDATE
        if ($action === 'update_stage') {
            $appId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : null;
            $stageId = isset($_POST['stage_id']) ? (int)$_POST['stage_id'] : null;
            $notes = trim($_POST['notes'] ?? '');

            if (!$appId || !$stageId || !verifyApplicationAccess($appId, $userId, $userRole, $conn)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access Denied or Invalid Parameters']);
                exit();
            }

            // Fetch stage details
            $stmtStage = $conn->prepare("SELECT stage_name FROM ats_stages WHERE id = :id");
            $stmtStage->execute(['id' => $stageId]);
            $stageName = $stmtStage->fetchColumn();

            if (!$stageName) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid stage parameter']);
                exit();
            }

            // Map stages to statuses
            $statusMap = [
                'applied' => 'applied',
                'screening' => 'screening',
                'shortlisted' => 'screening',
                'interview round 1' => 'interview',
                'interview round 2' => 'interview',
                'final interview' => 'interview',
                'offer' => 'offered',
                'joined' => 'hired',
                'rejected' => 'rejected'
            ];
            $cleanStageName = strtolower(trim($stageName));
            $mappedStatus = $statusMap[$cleanStageName] ?? 'screening';

            $conn->beginTransaction();

            // Fetch old stage for audit logging
            $oldStageId = $conn->query("SELECT current_stage_id FROM job_applications WHERE id = {$appId}")->fetchColumn();

            // Update application
            $stmt = $conn->prepare("UPDATE job_applications SET current_stage_id = :stage_id, status = :status, updated_at = NOW() WHERE id = :id");
            $stmt->execute(['stage_id' => $stageId, 'status' => $mappedStatus, 'id' => $appId]);

            // Save history
            $stmtHist = $conn->prepare("INSERT INTO application_stage_history (application_id, stage_id, notes, updated_by) VALUES (:app_id, :stage_id, :notes, :updated_by)");
            $stmtHist->execute([
                'app_id' => $appId,
                'stage_id' => $stageId,
                'notes' => $notes ?: "Stage changed to " . $stageName,
                'updated_by' => $userId
            ]);

            // Write log
            logAppAudit($conn, $userId, 'STAGE_TRANSITION', 'job_applications', $appId, ['stage_id' => $oldStageId], ['stage_id' => $stageId, 'status' => $mappedStatus]);

            // Create system notification
            $candName = $conn->query("SELECT u.full_name FROM job_applications ja JOIN candidates c ON ja.candidate_id = c.id JOIN users u ON c.user_id = u.id WHERE ja.id = {$appId}")->fetchColumn();
            createNotification($conn, $userId, "Candidate Stage Changed", "Candidate {$candName} was transitioned to {$stageName}.");

            $conn->commit();
            echo json_encode(['success' => true, 'message' => "Candidate moved to {$stageName} stage successfully!", 'stage' => $stageName]);
            exit();
        }

        // 7. INTERVIEW LOG
        if ($action === 'create_interview') {
            $appId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : null;
            $interviewDate = $_POST['interview_date'] ?? '';
            $type = $_POST['type'] ?? 'video';
            $interviewerId = !empty($_POST['interviewer_id']) ? (int)$_POST['interviewer_id'] : null;
            $feedback = trim($_POST['feedback'] ?? '');
            $rating = !empty($_POST['rating']) ? (int)$_POST['rating'] : null;
            $status = $_POST['status'] ?? 'scheduled';
            $approved = isset($_POST['feedback_approved']) ? (int)$_POST['feedback_approved'] : 0;

            if (!$appId || empty($interviewDate) || !verifyApplicationAccess($appId, $userId, $userRole, $conn)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access Denied or Invalid Parameters']);
                exit();
            }

            $stmt = $conn->prepare("
                INSERT INTO `interviews` (application_id, interviewer_id, interview_date, type, feedback, rating, status, feedback_approved)
                VALUES (:app_id, :interviewer_id, :interview_date, :type, :feedback, :rating, :status, :approved)
            ");
            $stmt->execute([
                'app_id' => $appId,
                'interviewer_id' => $interviewerId,
                'interview_date' => $interviewDate,
                'type' => $type,
                'feedback' => $feedback,
                'rating' => $rating,
                'status' => $status,
                'approved' => $approved
            ]);
            $intId = $conn->lastInsertId();

            logAppAudit($conn, $userId, 'SCHEDULE_INTERVIEW', 'interviews', $intId, null, ['status' => $status, 'date' => $interviewDate]);
            createNotification($conn, $userId, "New Interview Scheduled", "A new interview round has been logged for Candidate #{$appId}.");

            echo json_encode(['success' => true, 'message' => 'Interview saved and scheduled successfully!']);
            exit();
        }

        // 8. UPDATE CANDIDATE NOTES, TAGS & PRIORITY
        if ($action === 'save_metadata') {
            $appId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : null;
            $priority = $_POST['priority'] ?? 'Medium';
            $source = $_POST['source'] ?? 'Direct';
            $tags = trim($_POST['tags'] ?? '');
            $notes = trim($_POST['notes'] ?? '');

            if (!$appId || !verifyApplicationAccess($appId, $userId, $userRole, $conn)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access Denied']);
                exit();
            }

            $stmt = $conn->prepare("
                UPDATE job_applications 
                SET priority = :priority, source = :source, tags = :tags, notes = :notes, updated_at = NOW() 
                WHERE id = :id
            ");
            $stmt->execute([
                'priority' => $priority,
                'source'   => $source,
                'tags'     => $tags,
                'notes'    => $notes,
                'id'       => $appId
            ]);

            logAppAudit($conn, $userId, 'UPDATE_METADATA', 'job_applications', $appId, null, ['priority' => $priority, 'tags' => $tags]);
            echo json_encode(['success' => true, 'message' => 'Candidate metadata saved successfully!']);
            exit();
        }

        // 9. OFFER UPDATE
        if ($action === 'create_offer') {
            $appId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : null;
            $salaryOffered = isset($_POST['salary_offered']) ? (float)$_POST['salary_offered'] : 0.00;
            $status = $_POST['status'] ?? 'draft';
            $joinedDate = !empty($_POST['joined_date']) ? $_POST['joined_date'] : null;

            if (!$appId || !verifyApplicationAccess($appId, $userId, $userRole, $conn)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access Denied']);
                exit();
            }

            $stmt = $conn->prepare("
                INSERT INTO `offers` (application_id, salary_offered, status, joined_date)
                VALUES (:app_id, :salary_offered, :status, :joined_date)
                ON DUPLICATE KEY UPDATE salary_offered = :salary_offered, status = :status, joined_date = :joined_date
            ");
            $stmt->execute([
                'app_id' => $appId,
                'salary_offered' => $salaryOffered,
                'status' => $status,
                'joined_date' => $joinedDate
            ]);

            logAppAudit($conn, $userId, 'LOG_OFFER', 'offers', $appId, null, ['status' => $status, 'salary' => $salaryOffered]);
            createNotification($conn, $userId, "Offer Status Logged", "Candidate offer status updated to {$status}.");

            echo json_encode(['success' => true, 'message' => 'Offer details logged successfully!']);
            exit();
        }

        // 10. PLACEMENT UPDATE
        if ($action === 'create_placement') {
            $appId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : null;
            $joiningDate = $_POST['joining_date'] ?? '';
            $candidateStatus = $_POST['candidate_status'] ?? 'Joined';
            $retentionStatus = trim($_POST['retention_status'] ?? '');
            $bgvStatus = $_POST['bgv_status'] ?? 'Pending';
            $docStatus = $_POST['documentation_status'] ?? 'Pending';

            if (!$appId || empty($joiningDate) || !verifyApplicationAccess($appId, $userId, $userRole, $conn)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access Denied']);
                exit();
            }

            $stmt = $conn->prepare("
                INSERT INTO `placements` (application_id, joining_date, candidate_status, retention_status, bgv_status, documentation_status)
                VALUES (:app_id, :joining_date, :candidate_status, :retention_status, :bgv_status, :doc_status)
                ON DUPLICATE KEY UPDATE joining_date = :joining_date, candidate_status = :candidate_status, retention_status = :retention_status, bgv_status = :bgv_status, documentation_status = :doc_status
            ");
            $stmt->execute([
                'app_id' => $appId,
                'joining_date' => $joiningDate,
                'candidate_status' => $candidateStatus,
                'retention_status' => $retentionStatus,
                'bgv_status' => $bgvStatus,
                'doc_status' => $docStatus
            ]);

            logAppAudit($conn, $userId, 'LOG_PLACEMENT', 'placements', $appId, null, ['status' => $candidateStatus]);
            createNotification($conn, $userId, "Placement Updated", "Candidate #{$appId} placement status changed to {$candidateStatus}.");

            echo json_encode(['success' => true, 'message' => 'Placement details logged successfully!']);
            exit();
        }
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action parameters']);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server Error: ' . $e->getMessage()]);
}
