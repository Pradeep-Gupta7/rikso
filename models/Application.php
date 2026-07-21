<?php
/**
 * Application Model
 */
class Application {
    public $id;
    public $jobId;
    public $candidateId;
    public $resumePath;
    public $coverLetter;
    public $currentStageId;
    public $status;
    public $createdAt;
    public $updatedAt;

    public function __construct($data = []) {
        $this->id = $data['id'] ?? null;
        $this->jobId = $data['job_id'] ?? null;
        $this->candidateId = $data['candidate_id'] ?? null;
        $this->resumePath = $data['resume_path'] ?? null;
        $this->coverLetter = $data['cover_letter'] ?? null;
        $this->currentStageId = $data['current_stage_id'] ?? null;
        $this->status = $data['status'] ?? 'applied';
        $this->createdAt = $data['created_at'] ?? null;
        $this->updatedAt = $data['updated_at'] ?? null;
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'job_id' => $this->jobId,
            'candidate_id' => $this->candidateId,
            'status' => $this->status,
            'created_at' => $this->createdAt
        ];
    }
}
