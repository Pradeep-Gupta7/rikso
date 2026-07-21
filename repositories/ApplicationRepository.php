<?php
/**
 * Application Repository
 */

require_once __DIR__ . '/../models/Application.php';

class ApplicationRepository {
    private $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM `job_applications` WHERE `id` = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new Application($row) : null;
    }

    public function getApplicationsCount() {
        $stmt = $this->db->query("SELECT COUNT(*) AS count FROM `job_applications`");
        $row = $stmt->fetch();
        return $row ? (int)$row['count'] : 0;
    }

    public function create(Application $app) {
        $stmt = $this->db->prepare("
            INSERT INTO `job_applications` (`job_id`, `candidate_id`, `resume_path`, `cover_letter`, `current_stage_id`, `status`)
            VALUES (:job_id, :candidate_id, :resume_path, :cover_letter, :current_stage_id, :status)
        ");
        $stmt->execute([
            'job_id' => $app->jobId,
            'candidate_id' => $app->candidateId,
            'resume_path' => $app->resumePath,
            'cover_letter' => $app->coverLetter,
            'current_stage_id' => $app->currentStageId,
            'status' => $app->status
        ]);
        $app->id = $this->db->lastInsertId();
        return $app;
    }

    public function updateStatus($id, $status) {
        $stmt = $this->db->prepare("UPDATE `job_applications` SET `status` = :status WHERE `id` = :id");
        return $stmt->execute(['id' => $id, 'status' => $status]);
    }
}
