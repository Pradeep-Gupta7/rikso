<?php
/**
 * Job Repository
 */

require_once __DIR__ . '/../models/Job.php';

class JobRepository {
    private $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM `jobs` WHERE `id` = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new Job($row) : null;
    }

    public function getActiveJobsCount() {
        $stmt = $this->db->query("SELECT COUNT(*) AS count FROM `jobs` WHERE `status` = 'active'");
        $row = $stmt->fetch();
        return $row ? (int)$row['count'] : 0;
    }

    public function getJobsByEmployer($employerId) {
        $stmt = $this->db->prepare("SELECT * FROM `jobs` WHERE `employer_id` = :employer_id ORDER BY `created_at` DESC");
        $stmt->execute(['employer_id' => $employerId]);
        $rows = $stmt->fetchAll();
        return array_map(function($row) {
            return new Job($row);
        }, $rows);
    }
}
