<?php
/**
 * Consultancy Model
 */
class Consultancy {
    public $id;
    public $userId;
    public $name;
    public $website;
    public $companySize;
    
    // Evolved columns (Phase 5)
    public $ownerName;
    public $email;
    public $mobile;
    public $address;
    public $gstNumber;
    public $panNumber;
    public $bankName;
    public $accountNo;
    public $ifscCode;
    public $logoPath;
    public $status;
    public $credits;
    public $resumeCredits;
    public $jobCredits;
    public $unlockCredits;
    public $seatsPurchased;
    public $paymentType;
    public $payoutRate;
    public $paymentCycle;
    public $assignedManagerId;
    public $assignedRecruiterId;
    public $createdAt;
    public $updatedAt;

    // Join/Aggregated Stats Fields
    public $managerName;
    public $recruiterName;
    public $recruitersCount;
    public $activeJobsCount;
    public $closedJobsCount;
    public $draftJobsCount;
    public $totalJobsCount;
    public $clientsCount;
    public $candidatesCount;
    public $placementsCount;
    public $planName;
    public $subscriptionExpiry;

    public function __construct($data = []) {
        $this->id = $data['id'] ?? null;
        $this->userId = $data['user_id'] ?? null;
        $this->name = $data['name'] ?? '';
        $this->website = $data['website'] ?? null;
        $this->companySize = $data['company_size'] ?? null;
        $this->ownerName = $data['owner_name'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->mobile = $data['mobile'] ?? null;
        $this->address = $data['address'] ?? null;
        $this->gstNumber = $data['gst_number'] ?? null;
        $this->panNumber = $data['pan_number'] ?? null;
        $this->bankName = $data['bank_name'] ?? null;
        $this->accountNo = $data['account_no'] ?? null;
        $this->ifscCode = $data['ifsc_code'] ?? null;
        $this->logoPath = $data['logo_path'] ?? null;
        $this->status = $data['status'] ?? 'Active';
        $this->credits = isset($data['credits']) ? (int)$data['credits'] : 0;
        $this->resumeCredits = isset($data['resume_credits']) ? (int)$data['resume_credits'] : 0;
        $this->jobCredits = isset($data['job_credits']) ? (int)$data['job_credits'] : 0;
        $this->unlockCredits = isset($data['unlock_credits']) ? (int)$data['unlock_credits'] : 0;
        $this->seatsPurchased = isset($data['seats_purchased']) ? (int)$data['seats_purchased'] : 1;
        $this->paymentType = $data['payment_type'] ?? 'Percentage';
        $this->payoutRate = isset($data['payout_rate']) ? (float)$data['payout_rate'] : 0.00;
        $this->paymentCycle = $data['payment_cycle'] ?? '30 Days';
        $this->assignedManagerId = $data['assigned_manager_id'] ?? null;
        $this->assignedRecruiterId = $data['assigned_recruiter_id'] ?? null;
        $this->createdAt = $data['created_at'] ?? null;
        $this->updatedAt = $data['updated_at'] ?? null;

        // Populate join/aggregate fields if present
        $this->managerName = $data['manager_name'] ?? null;
        $this->recruiterName = $data['recruiter_name'] ?? null;
        $this->recruitersCount = isset($data['recruiters_count']) ? (int)$data['recruiters_count'] : 0;
        $this->activeJobsCount = isset($data['active_jobs_count']) ? (int)$data['active_jobs_count'] : 0;
        $this->closedJobsCount = isset($data['closed_jobs_count']) ? (int)$data['closed_jobs_count'] : 0;
        $this->draftJobsCount = isset($data['draft_jobs_count']) ? (int)$data['draft_jobs_count'] : 0;
        $this->totalJobsCount = isset($data['total_jobs_count']) ? (int)$data['total_jobs_count'] : 0;
        $this->clientsCount = isset($data['clients_count']) ? (int)$data['clients_count'] : 0;
        $this->candidatesCount = isset($data['candidates_count']) ? (int)$data['candidates_count'] : 0;
        $this->placementsCount = isset($data['placements_count']) ? (int)$data['placements_count'] : 0;
        $this->planName = $data['plan_name'] ?? 'Trial / Free';
        $this->subscriptionExpiry = $data['subscription_expiry'] ?? null;
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'name' => $this->name,
            'website' => $this->website,
            'company_size' => $this->companySize,
            'owner_name' => $this->ownerName,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'address' => $this->address,
            'gst_number' => $this->gstNumber,
            'pan_number' => $this->panNumber,
            'bank_name' => $this->bankName,
            'account_no' => $this->accountNo,
            'ifsc_code' => $this->ifscCode,
            'logo_path' => $this->logoPath,
            'status' => $this->status,
            'credits' => $this->credits,
            'resume_credits' => $this->resumeCredits,
            'job_credits' => $this->jobCredits,
            'unlock_credits' => $this->unlockCredits,
            'seats_purchased' => $this->seatsPurchased,
            'payment_type' => $this->paymentType,
            'payout_rate' => $this->payoutRate,
            'payment_cycle' => $this->paymentCycle,
            'assigned_manager_id' => $this->assignedManagerId,
            'assigned_recruiter_id' => $this->assignedRecruiterId,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt
        ];
    }
}
