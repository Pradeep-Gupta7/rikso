<?php
/**
 * Subscription Model
 */
class Subscription {
    public $id;
    public $companyId;
    public $planId;
    public $status;
    public $startDate;
    public $endDate;
    public $trialEndsAt;
    public $createdAt;
    public $updatedAt;

    public function __construct($data = []) {
        $this->id = $data['id'] ?? null;
        $this->companyId = $data['company_id'] ?? null;
        $this->planId = $data['plan_id'] ?? null;
        $this->status = $data['status'] ?? 'trial';
        $this->startDate = $data['start_date'] ?? null;
        $this->endDate = $data['end_date'] ?? null;
        $this->trialEndsAt = $data['trial_ends_at'] ?? null;
        $this->createdAt = $data['created_at'] ?? null;
        $this->updatedAt = $data['updated_at'] ?? null;
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'company_id' => $this->companyId,
            'plan_id' => $this->planId,
            'status' => $this->status,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate
        ];
    }
}
